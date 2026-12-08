# Buổi 10 – Bảng kiểm thử tổng thể (mẫu điền kết quả)

Điền cột “Kết quả thực tế” và “Đạt/Không đạt” sau khi chạy trên XAMPP/MySQL của bạn. Không đánh dấu đạt trước khi kiểm thử.

| Mã | Chức năng | Dữ liệu vào / thao tác | Kết quả mong đợi | Kết quả thực tế | Đạt/Không đạt |
|---|---|---|---|---|---|
| TC01 | Đăng ký | Email đã tồn tại | Báo email đã được sử dụng | Chưa kiểm thử | Chưa kiểm thử |
| TC02 | Đăng nhập | Sai mật khẩu | Không đăng nhập, báo lỗi | Chưa kiểm thử | Chưa kiểm thử |
| TC03 | Tìm kiếm | `' OR 1=1 --` | Không lộ toàn bộ dữ liệu, không lỗi SQL | Chưa kiểm thử | Chưa kiểm thử |
| TC04 | Giỏ hàng | Thay giá gửi từ trình duyệt | Máy chủ lấy giá trong CSDL | Chưa kiểm thử | Chưa kiểm thử |
| TC05 | Đặt hàng | Số lượng lớn hơn tồn kho | Từ chối, tồn kho không đổi | Chưa kiểm thử | Chưa kiểm thử |
| TC06 | Tranh chấp kho | Hai trình duyệt mua sản phẩm chỉ còn 1 | Không bán vượt tồn kho | Chưa kiểm thử | Chưa kiểm thử |
| TC07 | Hủy đơn | Hủy đơn SHIPPING | Bị từ chối | Chưa kiểm thử | Chưa kiểm thử |
| TC08 | Quyền xem đơn | Sửa ID đơn của khách khác | Trả 404/không lộ đơn | Chưa kiểm thử | Chưa kiểm thử |
| TC09 | Thanh toán | Gửi lại transaction_ref | Không tạo thanh toán trùng | Chưa kiểm thử | Chưa kiểm thử |
| TC10 | Đánh giá | Khách chưa mua gửi review | Bị từ chối | Chưa kiểm thử | Chưa kiểm thử |
| TC11 | Ảnh sản phẩm | Tạo sản phẩm chưa tải ảnh | Hiển thị ảnh mặc định | Chưa kiểm thử | Chưa kiểm thử |
| TC12 | Ảnh đại diện | Xóa ảnh đại diện khi còn ảnh khác | Ảnh kế tiếp thành đại diện | Chưa kiểm thử | Chưa kiểm thử |
| TC13 | Ảnh đại diện | Chọn ảnh khác làm đại diện | Chỉ một ảnh đại diện | Chưa kiểm thử | Chưa kiểm thử |
| TC14 | Upload ảnh | Đổi đuôi file PHP thành JPG | Từ chối file không phải ảnh | Chưa kiểm thử | Chưa kiểm thử |
| TC15 | Rà soát ảnh | Xóa thủ công tệp ảnh trên ổ đĩa | Báo cáo phát hiện tệp thiếu | Chưa kiểm thử | Chưa kiểm thử |
| TC16 | Phân quyền | Staff hủy đơn CONFIRMED | Bị từ chối | Chưa kiểm thử | Chưa kiểm thử |
| TC17 | Khuyến mãi | Áp mã hết lượt | Bị từ chối, không giảm giá | Chưa kiểm thử | Chưa kiểm thử |
| TC18 | Danh mục | Xóa danh mục đang có sản phẩm | Bị chặn hoặc ẩn | Chưa kiểm thử | Chưa kiểm thử |
| TC19 | Sản phẩm | Xóa sản phẩm đã có đơn | Bị chặn | Chưa kiểm thử | Chưa kiểm thử |
| TC20 | Báo cáo | Có đơn CANCELLED | Không tính vào doanh thu | Chưa kiểm thử | Chưa kiểm thử |
| TC21 | Đánh giá | Khách có đơn DELIVERED gửi 1 review | Lưu thành công, hiển thị sao và nhận xét | Chưa kiểm thử | Chưa kiểm thử |
| TC22 | Đánh giá | Cùng khách gửi review lần thứ hai | Bị chặn bởi ứng dụng và UNIQUE | Chưa kiểm thử | Chưa kiểm thử |
| TC23 | Khách hàng | Mở chi tiết khách hàng trong admin | Thấy thông tin và lịch sử đơn | Chưa kiểm thử | Chưa kiểm thử |
| TC24 | Báo cáo | Có đơn DELIVERED trong 14 ngày | Biểu đồ doanh thu cập nhật đúng | Chưa kiểm thử | Chưa kiểm thử |
| TC25 | Rà soát ảnh | Sản phẩm đang bán có 1 ảnh | Nằm trong danh sách dưới 2 ảnh | Chưa kiểm thử | Chưa kiểm thử |
