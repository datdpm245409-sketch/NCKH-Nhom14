<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Smart HRM & Chấm Công Khuôn Mặt AI - Nhóm 14 (ĐH An Giang)</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="app-shell">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div class="brand">
        <div class="brand-logo">AI</div>
        <div>
          <h1>Smart HRM</h1>
          <p>Nhóm 14 · NCKH25PM · AGU</p>
        </div>
      </div>
      <nav class="nav-menu">
        <button class="nav-btn active" data-tab="dashboard">📊 Tổng quan hệ thống</button>
        <button class="nav-btn" data-tab="checkin">📷 Chấm công Khuôn mặt AI</button>
        <button class="nav-btn" data-tab="employees">👥 Hồ sơ Nhân sự (BSON)</button>
        <button class="nav-btn" data-tab="logs">📋 Nhật ký & Báo cáo công</button>
        <button class="nav-btn" data-tab="exceptions">🛡️ Phê duyệt Ngoại lệ 2 cấp</button>
      </nav>
      <div class="sidebar-footer">
        <div class="status-pill" id="storageBadge">Đang kết nối...</div>
        <div class="status-pill online" id="networkBadge">🟢 Trực tuyến (Cloud Sync)</div>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
      <header class="topbar">
        <div>
          <h2 id="pageTitle">Bảng điều khiển Quản trị Nhân sự & Chấm công AI</h2>
          <p class="subtitle">Kiến trúc 4 tầng: YOLOv8-Face + FaceNet 128-D + HNSW + MongoDB Atlas / GCP</p>
        </div>
        <div class="topbar-actions">
          <label class="toggle-offline">
            <input type="checkbox" id="simulateOffline">
            <span>Giả lập mất mạng (Offline Edge)</span>
          </label>
          <a href="api.php?action=export_csv" class="btn btn-outline">⬇️ Xuất CSV Excel</a>
        </div>
      </header>

      <div id="toast" class="toast hidden"></div>

      <!-- TAB 1: DASHBOARD -->
      <section class="tab-panel active" id="tab-dashboard">
        <div class="kpi-grid">
          <div class="kpi-card">
            <span class="kpi-label">Hồ sơ nhân sự hoạt động</span>
            <strong class="kpi-value" id="statTotalEmp">0</strong>
            <span class="kpi-sub">Hỗ trợ mở rộng 1.000+ nhân sự</span>
          </div>
          <div class="kpi-card">
            <span class="kpi-label">Lượt chấm công hôm nay</span>
            <strong class="kpi-value" id="statToday">0</strong>
            <span class="kpi-sub"><span id="statOnTime">0</span> đúng giờ · <span id="statLate">0</span> đi muộn</span>
          </div>
          <div class="kpi-card highlight-green">
            <span class="kpi-label">Độ trễ phản hồi trung bình</span>
            <strong class="kpi-value" id="statLatency">0 ms</strong>
            <span class="kpi-sub">Mục tiêu nghiên cứu: &lt; 50 ms</span>
          </div>
          <div class="kpi-card highlight-blue">
            <span class="kpi-label">Độ chính xác AI (FaceNet)</span>
            <strong class="kpi-value" id="statAccuracy">98.4%</strong>
            <span class="kpi-sub">Cosine Threshold ≥ 0.75 · HNSW</span>
          </div>
        </div>

        <div class="grid-2">
          <div class="card">
            <h3>Biểu đồ phân bố độ trễ API (Mục tiêu &lt; 50ms)</h3>
            <canvas id="latencyChart" width="540" height="230"></canvas>
          </div>
          <div class="card">
            <h3>Nhật ký chấm công mới nhất</h3>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Nhân viên</th>
                    <th>Độ khớp</th>
                    <th>Độ trễ</th>
                    <th>Trạng thái</th>
                  </tr>
                </thead>
                <tbody id="recentLogsBody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <!-- TAB 2: AI FACE CHECK-IN -->
      <section class="tab-panel" id="tab-checkin">
        <div class="grid-2">
          <div class="card">
            <h3>Camera Thiết bị biên (YOLOv8-Face + CLAHE + Liveness)</h3>
            <div class="camera-box">
              <video id="cameraVideo" autoplay playsinline muted></video>
              <canvas id="cameraOverlay"></canvas>
              <div class="camera-placeholder" id="cameraPlaceholder">
                <p>Bấm <strong>Bật Camera</strong> để quét khuôn mặt thật hoặc dùng chế độ mô phỏng nhanh.</p>
              </div>
            </div>
            <div class="camera-controls">
              <button class="btn btn-outline" id="btnStartCam">🎥 Bật Camera</button>
              <button class="btn btn-outline" id="btnStopCam">⏹️ Tắt Camera</button>
              <button class="btn btn-primary" id="btnScanFace">✨ Quét mặt & Chấm công</button>
            </div>
          </div>

          <div class="card">
            <h3>Thông số phiên nhận diện 4 tầng</h3>
            <div class="form-group">
              <label>Chọn nhân viên đối chiếu mẫu (Demo nhận diện 1:N):</label>
              <select id="checkinEmpSelect"></select>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Loại chấm công:</label>
                <select id="checkinType">
                  <option value="CHECK_IN">Vào ca (CHECK_IN)</option>
                  <option value="CHECK_OUT">Tan ca (CHECK_OUT)</option>
                </select>
              </div>
              <div class="form-group">
                <label>Điểm thực thể sống (Liveness):</label>
                <select id="livenessSelect">
                  <option value="0.98">Người thật (0.98 - Hợp lệ)</option>
                  <option value="0.93">Người thật đeo khẩu trang (0.93)</option>
                  <option value="0.42">Giả mạo bằng ảnh/điện thoại (0.42 - Chặn)</option>
                </select>
              </div>
            </div>

            <div class="result-panel" id="scanResultBox">
              <h4>Kết quả phân tích AI</h4>
              <p class="muted">Chưa có lượt quét nào. Hãy nhấn nút <strong>Quét mặt & Chấm công</strong>.</p>
            </div>

            <div class="offline-box">
              <div class="offline-head">
                <strong>Hàng đợi ngoại tuyến (Offline Queue): <span id="offlineCount">0</span> bản ghi</strong>
                <button class="btn btn-sm btn-outline" id="btnSyncOffline">🔄 Đồng bộ lên máy chủ</button>
              </div>
              <p class="muted">Khi mất mạng, bản ghi vẫn được ký số & lưu cục bộ; tự động đồng bộ không trùng lặp khi có mạng lại.</p>
            </div>
          </div>
        </div>
      </section>

      <!-- TAB 3: EMPLOYEES -->
      <section class="tab-panel" id="tab-employees">
        <div class="grid-2-asym">
          <div class="card">
            <h3>Thêm / Đăng ký hồ sơ nhân sự mới</h3>
            <form id="addEmpForm">
              <div class="form-group">
                <label>Mã nhân viên (*)</label>
                <input type="text" id="empIdInput" placeholder="VD: EMP0011" required>
              </div>
              <div class="form-group">
                <label>Họ và tên (*)</label>
                <input type="text" id="empNameInput" placeholder="VD: Nguyễn Văn An" required>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Phòng ban</label>
                  <select id="empDeptInput">
                    <option>Kỹ thuật phần mềm</option>
                    <option>Nhân sự (HR)</option>
                    <option>Kinh doanh</option>
                    <option>Tài chính - Kế toán</option>
                    <option>Vận hành hệ thống</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Chi nhánh (Pre-filtering)</label>
                  <select id="empBranchInput">
                    <option value="BR-01">BR-01 (An Giang)</option>
                    <option value="BR-02">BR-02 (TP.HCM)</option>
                    <option value="BR-03">BR-03 (Cần Thơ)</option>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label>Thuộc tính mở rộng động (JSON / BSON Dynamic Schema)</label>
                <input type="text" id="empCustomInput" value='{"chung_chi":"AI Specialist","ca_lam":"Hanh chinh"}'>
              </div>
              <button type="submit" class="btn btn-primary full-width">➕ Lưu hồ sơ & Trích xuất Vector 128-D</button>
            </form>
          </div>

          <div class="card">
            <h3>Danh sách hồ sơ nhân sự (<span id="empListCount">0</span>)</h3>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Mã NV</th>
                    <th>Họ và tên</th>
                    <th>Phòng ban</th>
                    <th>Chi nhánh</th>
                    <th>Thuộc tính mở rộng (BSON)</th>
                  </tr>
                </thead>
                <tbody id="employeesTableBody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <!-- TAB 4: ATTENDANCE LOGS -->
      <section class="tab-panel" id="tab-logs">
        <div class="card">
          <div class="card-head">
            <h3>Nhật ký chấm công toàn hệ thống</h3>
            <div class="filters">
              <input type="text" id="logSearchInput" placeholder="Tìm mã NV hoặc họ tên...">
              <select id="logStatusFilter">
                <option value="ALL">Tất cả trạng thái</option>
                <option value="ON_TIME">Đúng giờ (ON_TIME)</option>
                <option value="LATE">Đi muộn (LATE)</option>
              </select>
            </div>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Mã sự kiện</th>
                  <th>Nhân viên</th>
                  <th>Chi nhánh</th>
                  <th>Loại</th>
                  <th>Cosine Sim</th>
                  <th>Độ trễ</th>
                  <th>Trạng thái</th>
                  <th>Thời gian</th>
                </tr>
              </thead>
              <tbody id="allLogsBody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 5: EXCEPTIONS -->
      <section class="tab-panel" id="tab-exceptions">
        <div class="grid-2-asym">
          <div class="card">
            <h3>Báo cáo sự cố nhận diện (Human-in-the-Loop)</h3>
            <form id="exceptionForm">
              <div class="form-group">
                <label>Nhân viên gặp sự cố</label>
                <select id="excEmpSelect"></select>
              </div>
              <div class="form-group">
                <label>Lý do ngoại lệ (ánh sáng yếu, chấn thương, thay đổi ngoại hình...)</label>
                <textarea id="excReasonInput" rows="4" placeholder="Mô tả chi tiết thời điểm và lý do..." required></textarea>
              </div>
              <button type="submit" class="btn btn-primary full-width">📩 Gửi yêu cầu phê duyệt</button>
            </form>
          </div>
          <div class="card">
            <h3>Danh sách phê duyệt 2 cấp (Trưởng bộ phận → Nhân sự C&B)</h3>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Nhân viên</th>
                    <th>Lý do</th>
                    <th>Tiến trình duyệt</th>
                    <th>Thao tác</th>
                  </tr>
                </thead>
                <tbody id="exceptionsBody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script src="assets/app.js"></script>
</body>
</html>
