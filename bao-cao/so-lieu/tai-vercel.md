# Đo tải nhẹ trên bản Vercel

Chưa chạy. Lý do: chưa có địa chỉ bản triển khai Vercel (người dùng tự deploy). Số đo hiện có là bản cục bộ ở `tai-cuc-bo.md`, không phải Vercel.

Lệnh khi có địa chỉ (giới hạn của công cụ: tối đa 20 kết nối, 60 giây mỗi endpoint):

```
npm run load -- --url https://<bản-vercel> --out bao-cao/so-lieu/tai-vercel.md
```
