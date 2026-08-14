import { CommonModule } from '@angular/common';
import { HttpClient, HttpHeaders, HttpParams } from '@angular/common/http';
import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';

interface User { id: number; name: string; email: string; role: 'admin' | 'customer'; }
interface Category { id: number; name: string; }
interface Product {
  id: number; category_id: number; name: string; description: string; descripcion?: string;
  price: string | number; stock: number; image_url: string | null; active: boolean;
  category?: Category;
}
interface CartItem { product: Product; quantity: number; }
interface OrderItem { product_name: string; quantity: number; unit_price: string; subtotal: string; }
interface Order { id: number; total: string; status: string; created_at: string; items: OrderItem[]; }

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './app.html',
  styleUrl: './app.css'
})
export class App implements OnInit {
  private readonly apiUrl = ((window as unknown as { MARKETPLACE_API_URL?: string }).MARKETPLACE_API_URL ?? '/api').replace(/\/$/, '');
  user: User | null = null;
  token = '';
  view: 'catalog' | 'auth' | 'cart' | 'orders' | 'admin' = 'catalog';
  authMode: 'login' | 'register' = 'login';
  auth = { name: '', email: '', password: '', password_confirmation: '' };
  products: Product[] = [];
  categories: Category[] = [];
  orders: Order[] = [];
  cart: CartItem[] = [];
  selectedProduct: Product | null = null;
  failedImageUrls = new Set<string>();
  search = '';
  categoryId = '';
  loading = false;
  message = '';
  error = '';
  productForm: Partial<Product> = this.emptyProduct();

  constructor(private http: HttpClient, private changeDetector: ChangeDetectorRef) {}

  ngOnInit(): void {
    this.token = localStorage.getItem('marketplace_token') ?? '';
    const savedUser = localStorage.getItem('marketplace_user');
    if (savedUser && this.token) {
      try { this.user = JSON.parse(savedUser); } catch { this.clearSession(); }
    }
    this.restoreCart();
    this.loadCategories();
    this.loadProducts();
    if (this.user) this.verifySession();
  }

  get cartCount(): number { return this.cart.reduce((sum, item) => sum + item.quantity, 0); }
  get cartTotal(): number { return this.cart.reduce((sum, item) => sum + Number(item.product.price) * item.quantity, 0); }
  get isAdmin(): boolean { return this.user?.role === 'admin'; }

  show(view: typeof this.view): void {
    this.clearNotices();
    if ((view === 'cart' || view === 'orders' || view === 'admin') && !this.user) {
      this.error = 'Inicia sesión para acceder a esta sección.';
      this.view = 'auth';
      return;
    }
    if (view === 'admin' && !this.isAdmin) {
      this.error = 'Esta sección es exclusiva para administradores.';
      return;
    }
    this.view = view;
    if (view === 'orders') this.loadOrders();
    if (view === 'admin') this.loadProducts(true);
  }

  submitAuth(): void {
    this.clearNotices();
    if (!this.auth.email || !this.auth.password || (this.authMode === 'register' && !this.auth.name)) {
      this.error = 'Completa todos los campos obligatorios.';
      return;
    }
    const endpoint = this.authMode === 'login' ? 'login' : 'register';
    this.loading = true;
    this.http.post<{ message: string; token: string; user: User }>(`${this.apiUrl}/${endpoint}`, this.auth)
      .subscribe({
        next: response => {
          this.loading = false;
          this.token = response.token;
          this.user = response.user;
          localStorage.setItem('marketplace_token', this.token);
          localStorage.setItem('marketplace_user', JSON.stringify(this.user));
          this.restoreCart();
          this.auth = { name: '', email: '', password: '', password_confirmation: '' };
          this.message = response.message;
          this.view = 'catalog';
        },
        error: error => { this.loading = false; this.error = this.apiError(error); }
      });
  }

  logout(): void {
    this.http.post(`${this.apiUrl}/logout`, {}, { headers: this.headers() }).subscribe({
      next: () => this.finishLogout('Sesión cerrada correctamente.'),
      error: () => this.finishLogout('La sesión local fue cerrada.')
    });
  }

  loadProducts(includeInactive = false): void {
    let params = new HttpParams();
    if (this.search.trim()) params = params.set('search', this.search.trim());
    if (this.categoryId) params = params.set('category_id', this.categoryId);
    if (includeInactive && this.isAdmin) params = params.set('include_inactive', '1');
    this.loading = true;
    this.http.get<{ products: Product[] }>(`${this.apiUrl}/products`, { params, headers: this.headers() })
      .subscribe({
        next: response => {
          this.products = (response.products ?? []).map(product => this.normalizeProduct(product));
          this.loading = false;
          this.changeDetector.markForCheck();
        },
        error: error => {
          this.loading = false;
          this.error = this.apiError(error);
          this.changeDetector.markForCheck();
        }
      });
  }

  loadCategories(): void {
    this.http.get<{ categories: Category[] }>(`${this.apiUrl}/categories`).subscribe({
      next: response => {
        this.categories = response.categories ?? [];
        this.changeDetector.markForCheck();
      },
      error: error => {
        this.error = this.apiError(error);
        this.changeDetector.markForCheck();
      }
    });
  }

  openDetail(product: Product): void {
    this.http.get<{ product: Product }>(`${this.apiUrl}/products/${product.id}`).subscribe({
      next: response => {
        this.selectedProduct = this.normalizeProduct(response.product);
        this.changeDetector.markForCheck();
      },
      error: error => {
        this.error = this.apiError(error);
        this.changeDetector.markForCheck();
      }
    });
  }

  addToCart(product: Product): void {
    this.clearNotices();
    if (!this.user) {
      this.error = 'Inicia sesión para agregar productos al carrito.';
      this.view = 'auth';
      return;
    }
    if (product.stock < 1) { this.error = 'Este producto no tiene existencias.'; return; }
    const existing = this.cart.find(item => item.product.id === product.id);
    if (existing) {
      if (existing.quantity >= product.stock) { this.error = 'No hay más existencias disponibles.'; return; }
      existing.quantity++;
    } else {
      this.cart.push({ product, quantity: 1 });
    }
    this.saveCart();
    this.message = `${product.name} se agregó al carrito.`;
  }

  changeQuantity(item: CartItem, amount: number): void {
    const quantity = item.quantity + amount;
    if (quantity < 1) { this.removeFromCart(item); return; }
    if (quantity > item.product.stock) { this.error = 'La cantidad supera las existencias disponibles.'; return; }
    item.quantity = quantity;
    this.saveCart();
  }

  removeFromCart(item: CartItem): void {
    this.cart = this.cart.filter(current => current.product.id !== item.product.id);
    this.saveCart();
  }

  checkout(): void {
    this.clearNotices();
    if (!this.cart.length) { this.error = 'No se puede finalizar un carrito vacío.'; return; }
    this.loading = true;
    const items = this.cart.map(item => ({ product_id: item.product.id, quantity: item.quantity }));
    this.http.post<{ message: string; order: Order }>(`${this.apiUrl}/orders`, { items }, { headers: this.headers() })
      .subscribe({
        next: response => {
          this.loading = false;
          this.cart = [];
          this.saveCart();
          this.message = `${response.message} Folio #${response.order.id}.`;
          this.loadProducts();
          this.view = 'orders';
          this.loadOrders();
        },
        error: error => { this.loading = false; this.error = this.apiError(error); }
      });
  }

  loadOrders(): void {
    this.loading = true;
    this.http.get<{ orders: Order[] }>(`${this.apiUrl}/orders`, { headers: this.headers() }).subscribe({
      next: response => { this.orders = response.orders; this.loading = false; },
      error: error => { this.loading = false; this.error = this.apiError(error); }
    });
  }

  editProduct(product: Product): void {
    this.productForm = { ...product };
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  saveProduct(): void {
    this.clearNotices();
    const payload = this.productForm;
    if (!payload.name || !payload.description || !payload.category_id || Number(payload.price) <= 0 || Number(payload.stock) < 0) {
      this.error = 'Completa el producto con precio positivo y existencias válidas.';
      return;
    }
    const id = payload.id;
    const request = id
      ? this.http.put<{ message: string }>(`${this.apiUrl}/products/${id}`, payload, { headers: this.headers() })
      : this.http.post<{ message: string }>(`${this.apiUrl}/products`, payload, { headers: this.headers() });
    this.loading = true;
    request.subscribe({
      next: response => {
        this.loading = false;
        this.message = response.message;
        this.productForm = this.emptyProduct();
        this.loadProducts(true);
      },
      error: error => { this.loading = false; this.error = this.apiError(error); }
    });
  }

  deactivateProduct(product: Product): void {
    if (!confirm(`¿Desactivar ${product.name}?`)) return;
    this.http.delete<{ message: string }>(`${this.apiUrl}/products/${product.id}`, { headers: this.headers() }).subscribe({
      next: response => { this.message = response.message; this.loadProducts(true); },
      error: error => this.error = this.apiError(error)
    });
  }

  resetProductForm(): void { this.productForm = this.emptyProduct(); }
  hasImageFailed(url: string | null): boolean { return !!url && this.failedImageUrls.has(url); }
  imageError(url: string | null): void {
    if (url) this.failedImageUrls.add(url);
    this.changeDetector.markForCheck();
  }
  money(value: string | number): string { return Number(value).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' }); }

  private verifySession(): void {
    this.http.get<{ user: User }>(`${this.apiUrl}/me`, { headers: this.headers() }).subscribe({
      next: response => this.user = response.user,
      error: () => this.finishLogout('Tu sesión expiró. Inicia sesión nuevamente.')
    });
  }

  private finishLogout(message: string): void {
    this.clearSession();
    this.message = message;
    this.view = 'catalog';
  }

  private clearSession(): void {
    this.user = null;
    this.token = '';
    this.cart = [];
    localStorage.removeItem('marketplace_token');
    localStorage.removeItem('marketplace_user');
  }

  private cartKey(): string { return `marketplace_cart_${this.user?.id ?? 'guest'}`; }
  private saveCart(): void { localStorage.setItem(this.cartKey(), JSON.stringify(this.cart)); }
  private restoreCart(): void {
    try { this.cart = JSON.parse(localStorage.getItem(this.cartKey()) ?? '[]'); }
    catch { this.cart = []; }
  }

  private headers(): HttpHeaders {
    return this.token ? new HttpHeaders({ Authorization: `Bearer ${this.token}` }) : new HttpHeaders();
  }

  private clearNotices(): void { this.message = ''; this.error = ''; }
  private apiError(error: any): string {
    if (error.status === 0) return 'No fue posible conectar con el servidor. Verifica que Laravel esté ejecutándose.';
    const errors = error.error?.errors;
    if (errors) return Object.values(errors).flat().join(' ');
    return error.error?.message ?? 'Ocurrió un error inesperado.';
  }

  private normalizeProduct(product: Product): Product {
    return { ...product, description: product.description ?? product.descripcion ?? '' };
  }

  private emptyProduct(): Partial<Product> {
    return { name: '', description: '', category_id: undefined, price: undefined, stock: 0, image_url: '', active: true };
  }
}
