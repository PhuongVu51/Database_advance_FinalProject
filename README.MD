readme_content = """# Vinmec CRM System - Clinical & Patient Management Portal

## 📌 Giới thiệu dự án
Hệ thống **Vinmec CRM System** là một nền tảng quản trị bệnh viện và tương tác bệnh nhân toàn diện, được thiết kế nhằm tối ưu hóa quy trình khám chữa bệnh từ bước đăng ký hẹn khám, quản lý tài chính hành chính đến thực thi lâm sàng của bác sĩ. Hệ thống hỗ trợ phân quyền chặt chẽ với 3 nhóm đối tượng sử dụng chính: Bệnh nhân (Patient), Bác sĩ (Doctor), và Quản trị viên (Admin).

## 🚀 Tính năng cốt lõi

### 1. Phân hệ Bệnh nhân (Patient Portal)
* **Đăng ký hẹn khám linh hoạt:** Hỗ trợ cả hai luồng: Khách vãng lai (Guest Booking) và Bệnh nhân đã đăng nhập (Authenticated Booking) tự động điền thông tin trắc lượng (chiều cao, cân nặng, nhóm máu).
* **Bảng điều khiển cá nhân (Patient Dashboard):** Theo dõi các lịch hẹn sắp tới, hiển thị trạng thái thanh toán trực quan.
* **Hồ sơ bệnh án & Thanh toán tích hợp:** Xem chi tiết hồ sơ buổi khám (Appointment Dossier) và thanh toán tự động qua mã **VietQR** động (mức phí cố định 150.000 VND).

### 2. Phân hệ Bác sĩ (Doctor Portal)
* **Tổng quan hằng ngày (Daily Overview):** Theo dõi số lượng ca khám mới, lịch hẹn còn lại và tin nhắn chưa đọc thông qua biểu đồ tiến trình thời gian trực quan.
* **Quản lý hàng đợi khám (Consultation Hub):** Tiếp nhận bệnh nhân theo thời gian thực, quản lý trạng thái xếp hàng (In Queue, Scheduled, Completed).
* **Hồ sơ lâm sàng chi tiết:** Truy xuất dữ liệu trắc lượng, lý do khám và lịch sử bệnh án dòng thời gian (Longitudinal Medical History) của bệnh nhân để hỗ trợ chẩn đoán.
* **Kê đơn & Chẩn đoán:** Giao diện nhập liệu chẩn đoán lâm sàng và phác đồ thuốc nhanh chóng.

### 3. Phân hệ Quản trị viên (Admin Portal)
* **Bảng điều khiển trung tâm (Hospital Overview):** Thống kê số lượng bác sĩ đang hoạt động, tổng số bệnh nhân đăng ký, lịch hẹn trong ngày và các yêu cầu chờ xử lý.
* **Xác thực thanh toán (Pending Payment Requests):** Duyệt đối soát các giao dịch chuyển khoản VietQR từ bệnh nhân, cập nhật trạng thái lịch hẹn sang "Confirmed" theo thời gian thực.

## 🗄️ Kiến trúc Cơ sở Dữ liệu (Database Architecture)
Hệ thống sử dụng cơ sở dữ liệu quan hệ (RDBMS) với các bảng chính:
* `Patients`: Lưu trữ thông tin cá nhân, tài khoản mật khẩu (đã hash) và dữ liệu trắc lượng (`pa_height`, `pa_weight`, `pa_blood_type`).
* `Doctors`: Quản lý danh sách bác sĩ, học vị (`do_degree`), chuyên khoa và trạng thái hoạt động.
* `Specializations`: Danh mục các chuyên khoa (Cardiology, Pediatrics, Neurology, Dermatology...).
* `Hospitals`: Thông tin các cơ sở bệnh viện trong mạng lưới Vinmec.
* `Appointments`: Quản lý lịch hẹn, trạng thái (`Pending`, `Confirmed`, `In Queue`, `Completed`) và ghi chú triệu chứng.
* `Payments`: Theo dõi trạng thái hóa đơn (`Unpaid`, `Paid`) và mã giao dịch.
* `Health_Records`: Lưu trữ lịch sử bệnh án, chẩn đoán tóm tắt và lời dặn của bác sĩ.

## 💻 Công nghệ sử dụng (Tech Stack)
* **Frontend:** HTML5, CSS3 (Custom Responsive Layout), JavaScript (AJAX dynamic loading).
* **Backend:** Ngôn ngữ máy chủ (PHP / NodeJS / Python) xử lý Logic và Session.
* **Database:** MySQL / MariaDB (Tối ưu hóa bằng các truy vấn `INNER JOIN`, `LEFT JOIN` và giao dịch Transaction an toàn).
* **Tích hợp:** Chuẩn mã hóa tài khoản RBAC, Cổng thanh toán VietQR (Napas247).

## 🛠️ Hướng dẫn cài đặt và khởi chạy
1. **Clone dự án:**