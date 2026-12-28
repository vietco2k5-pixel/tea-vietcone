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
  short_description?: string | null;
  options?: CardOption[];
}

/** Quy cách rút gọn đi kèm thẻ sản phẩm, đủ để thêm vào giỏ ngay từ danh sách. */
export interface CardOption {
  id: number;
  label: string;
  weight_g: number;
  price: number;
  compare_at_price: number | null;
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

export interface TraceSection {
  key: string;
  title: string;
  icon: string;
  rows: { key: string; label: string; value: string; map: boolean }[];
  steps_title: string | null;
  steps: string[];
  note: string | null;
  images: string[];
}

export interface Traceability {
  certificates: string[];
  sections: TraceSection[];
}

export interface ProductDetail extends ProductCard {
  traceability: Traceability | null;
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

export type OrderStatus =
  | 'pending_payment' | 'pending_verification' | 'pending_confirmation' | 'confirmed' | 'processing'
  | 'shipping' | 'completed' | 'cancelled' | 'delivery_failed' | 'returning' | 'returned';
export type PaymentMethod = 'cod' | 'momo' | 'vietqr';

export interface OrderHistory {
  from_status: string | null;
  to_status: string;
  to_label: string;
  note: string | null;
  created_at: string | null;
}
export interface OrderItem {
  variant_id: number | null;
  sku: string;
  product_name: string;
  variant_label: string;
  unit_price: number;
  quantity: number;
  line_total: number;
}
export interface OrderPayment {
  id: number;
  method: PaymentMethod;
  status: string;
  status_label: string;
  expected_amount: number;
  received_amount: number | null;
  pay_url: string | null;
  qr_url: string | null;
  paid_at: string | null;
  created_at: string | null;
}
export interface ShipmentEvent {
  status_code: string;
  status_name: string | null;
  note: string | null;
  occurred_at: string | null;
}
export interface Shipment {
  carrier: 'viettelpost' | 'simulated' | 'manual';
  carrier_label: string;
  simulated: boolean;
  /** Vận đơn Viettel Post tạo trên môi trường thử nghiệm (hành trình được mô phỏng). */
  sandbox?: boolean;
  tracking_code: string;
  status_code: string | null;
  status_name: string | null;
  events: ShipmentEvent[];
}
export interface Order {
  id: number;
  order_code: string;
  status: OrderStatus;
  status_label: string;
  payment_method: PaymentMethod;
  payment_method_label: string;
  payment_status: string;
  payment_status_label: string;
  subtotal: number;
  shipping_fee: number;
  total_amount: number;
  recipient_name: string;
  recipient_phone: string;
  shipping_address: string;
  note: string | null;
  tracking_code: string | null;
  shipment?: Shipment | null;
  cancel_reason: string | null;
  payment_expires_at: string | null;
  created_at: string | null;
  completed_at: string | null;
  item_count?: number;
  items?: OrderItem[];
  history?: OrderHistory[];
  payments?: OrderPayment[];
  refunds?: OrderRefund[];
  pending_cancellation?: boolean;
  can: { cancel_request: boolean; change_method: boolean; pay: boolean; return_request: boolean; return_any_reason?: boolean; invoice: boolean };
}
export interface OrderRefund {
  id: number;
  amount: number;
  status: string;
  status_label: string;
  kind_label: string;
  account: string | null;
  processed_at: string | null;
}
export interface ShippingQuote {
  zone_id: number;
  zone_name: string;
  base_fee: number;
  fee: number;
  cod_enabled: boolean;
  free_shipping: boolean;
  free_shipping_remaining: number | null;
}
