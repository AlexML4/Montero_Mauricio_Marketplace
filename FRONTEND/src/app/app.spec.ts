import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { App } from './app';

describe('App', () => {
  beforeEach(async () => {
    localStorage.clear();
    await TestBed.configureTestingModule({
      imports: [App],
      providers: [provideHttpClient(), provideHttpClientTesting()]
    }).compileComponents();
  });

  it('creates the marketplace application', () => {
    expect(TestBed.createComponent(App).componentInstance).toBeTruthy();
  });

  it('prevents checkout with an empty cart', () => {
    const app = TestBed.createComponent(App).componentInstance;
    app.checkout();
    expect(app.error).toContain('carrito vacío');
  });

  it('renders products and categories returned by the API', async () => {
    const fixture = TestBed.createComponent(App);
    const app = fixture.componentInstance;
    const http = TestBed.inject(HttpTestingController);
    fixture.detectChanges();

    http.expectOne('/api/categories').flush({
      categories: [
        { id: 1, name: 'Tecnología' },
        { id: 2, name: 'Ropa y Moda' }
      ]
    });
    http.expectOne('/api/products').flush({
      products: [
        { id: 1, category_id: 1, name: 'Laptop Gamer', descripcion: 'Procesador rápido', price: '18500.00', stock: 5, image_url: 'https://drive.google.com/thumbnail?id=laptop&sz=w1200', active: true },
        { id: 2, category_id: 2, name: 'Tenis Deportivos', descripcion: 'Calzado cómodo', price: '1200.00', stock: 15, image_url: 'https://drive.google.com/thumbnail?id=tenis&sz=w1200', active: true }
      ]
    });
    await fixture.whenStable();

    const rendered = fixture.nativeElement as HTMLElement;
    const productNames = Array.from(rendered.querySelectorAll('.product-card h3'))
      .map(element => element.textContent?.trim());
    const categoryNames = Array.from(rendered.querySelectorAll('select[name="category"] option'))
      .map(element => element.textContent?.trim());

    expect(productNames).toEqual(['Laptop Gamer', 'Tenis Deportivos']);
    expect(categoryNames).toContain('Tecnología');
    expect(categoryNames).toContain('Ropa y Moda');
    const productImages = Array.from(rendered.querySelectorAll<HTMLImageElement>('.product-card img'));
    expect(productImages.map(image => image.getAttribute('src'))).toEqual([
      'https://drive.google.com/thumbnail?id=laptop&sz=w1200',
      'https://drive.google.com/thumbnail?id=tenis&sz=w1200'
    ]);
    expect(rendered.querySelectorAll('.product-card .image-wrap span').length).toBe(0);

    productImages[0].dispatchEvent(new Event('error'));
    await fixture.whenStable();
    expect(rendered.querySelectorAll('.product-card img').length).toBe(1);
    expect(rendered.querySelectorAll('.product-card .image-wrap span').length).toBe(1);

    app.search = 'Laptop';
    app.categoryId = '1';
    app.loadProducts();
    const filteredRequest = http.expectOne(request =>
      request.url === '/api/products' &&
      request.params.get('search') === 'Laptop' &&
      request.params.get('category_id') === '1'
    );
    filteredRequest.flush({
      products: [
        { id: 1, category_id: 1, name: 'Laptop Gamer', descripcion: 'Procesador rápido', price: '18500.00', stock: 5, image_url: null, active: true }
      ]
    });
    await fixture.whenStable();

    const filteredNames = Array.from(rendered.querySelectorAll('.product-card h3'))
      .map(element => element.textContent?.trim());
    expect(filteredNames).toEqual(['Laptop Gamer']);
    http.verify();
  });
});
