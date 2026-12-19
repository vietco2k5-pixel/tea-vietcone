export interface User {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: 'customer' | 'admin';
  email_verified: boolean;
  created_at?: string;
}

export interface ProductCard {
  id: number;
  slug: string;
  name: string;
  category: { slug: string; name: string };
  tea_type: string;
  tea_type_label: string;
  image: string | null;
  min_price: number;
  max_price: number;
  packagings: string[];
  weights: number[];
  taste: string;
  taste_label: string;
  astringency: number | null;
  purposes: string[];
  is_featured: boolean;
  in_stock: boolean;
}

export interface Variant {
  id: number;
  sku: string;
  weight_g: number;
  packaging: string;
  packaging_label: string;
  label: string;
  price: number;
  compare_at_price: number | null;
  available: number;
  in_stock: boolean;
}

export interface ProductDetail extends ProductCard {
  short_description: string | null;
  description: string | null;
  origin: string;
  brewing_guide: string | null;
  storage_guide: string | null;
  images: { url: string; alt: string }[];
  variants: Variant[];
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  image: string | null;
  product_count: number;
}

export interface Paginated<T> {
  data: T[];
  meta: { current_page: number; last_page: number; per_page: number; total: number };
}

export interface Address {
  id: number;
  recipient_name: string;
  phone: string;
  province_code: string;
  province_name: string;
  ward: string;
  street: string;
  full_address: string;
  is_default: boolean;
}
