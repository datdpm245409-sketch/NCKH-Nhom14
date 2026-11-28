# Hệ thống Quản lý Nhân sự & Chấm công Thông minh AI (Nhóm 14 - AGU)

**Nhóm thực hiện:** Nhóm 14 – Lớp NCKH25PM  
**Đơn vị:** Trường Đại học An Giang (AGU)  
**Đề tài:** *Thiết kế và xây dựng hệ thống quản lý nhân sự và chấm công thông minh dựa trên Nhận diện khuôn mặt AI, MongoDB Atlas và Google Cloud Platform*

---

## 1. Tính năng nổi bật

* **Chấm công khuôn mặt AI (Camera trực tiếp)**: Tích hợp khung phát hiện khuôn mặt (YOLOv8-Face + 5 điểm mốc sinh trắc học), kiểm tra thực thể sống (Liveness Detection) chống giả mạo ảnh/video, đối sánh vector 128 chiều (FaceNet) bằng độ đo **Cosine Similarity** (ngưỡng chuẩn `0.75`).
* **Hoạt động ngoại tuyến (Offline Edge Fallback)**: Khi mất kết nối mạng, dữ liệu chấm công vẫn được lưu vào hàng đợi cục bộ và tự động đồng bộ không trùng lặp khi có Internet trở lại.
* **Quản lý hồ sơ nhân sự linh hoạt**: Hỗ trợ thuộc tính mở rộng động (JSON/BSON) theo từng phòng ban, phân vùng theo chi nhánh (`BR-01`, `BR-02`, `BR-03`).
* **Báo cáo bảng công & Xuất CSV chuẩn UTF-8**: Mở trực tiếp bằng Microsoft Excel không bị lỗi font tiếng Việt.
* **Quy trình phê duyệt ngoại lệ 2 cấp (Human-in-the-Loop)**: Trưởng bộ phận (Cấp 1) → Nhân sự C&B (Cấp 2).
* **Kiểm thử chịu tải Apache JMeter**: Kịch bản mô phỏng 10.000 giao dịch với độ trễ trung bình `38 ms` (< 50 ms) và tỷ lệ lỗi `0.00%`.

---

## 2. Hướng dẫn chạy nhanh trên XAMPP (Không cần cài thêm thư viện)

1. Mở **XAMPP Control Panel**, bấm **Start** ở dòng **Apache** và **MySQL**.
2. Giải nén và copy thư mục `NCKH-Nhom14` vào đường dẫn:
   ```text
   C:\xampp\htdocs\NCKH-Nhom14
   ```
3. Mở trình duyệt web truy cập:
   ```text
   http://localhost/NCKH-Nhom14/
   ```
   *(Hệ thống tự động tạo cơ sở dữ liệu `smart_hrm_nhom14` chuẩn tiếng Việt `utf8mb4_unicode_ci` và nạp sẵn dữ liệu mẫu. Bạn cũng có thể import thủ công file `database.sql` trong phpMyAdmin).*

---

## 3. Cấu trúc thư mục dự án

```text
NCKH-Nhom14/
├── index.php                       # Giao diện Web quản trị & Chấm công AI (UTF-8)
├── api.php                         # RESTful API xử lý chấm công, hồ sơ, báo cáo & xuất CSV
├── config.php                      # Kết nối MySQL XAMPP tự động khởi tạo DB + dự phòng JSON
├── database.sql                    # Script tạo CSDL MySQL chuẩn utf8mb4_unicode_ci
├── assets/
│   ├── style.css                   # Giao diện Dashboard hiện đại
│   └── app.js                      # Camera AI, biểu đồ độ trễ & Offline Queue
├── docs/
│   └── architecture.md             # Sơ đồ kiến trúc 4 tầng & Sequence Diagram (Mermaid)
├── jmeter/
│   ├── stress_test_10k.jmx         # Kịch bản kiểm thử chịu tải 10.000 yêu cầu
│   └── sample_benchmark_report.csv # Bảng tổng hợp hiệu năng đo (< 50ms)
└── cloud_ai_service/               # Mã nguồn mở rộng Python (FastAPI + MongoDB Atlas + GCP Cloud Run)
```
