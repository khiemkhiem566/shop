<?php
class AdminCouponController extends AdminController {
    public function index(): void {
        $coupons = Coupon::all('created_at DESC, id DESC');
        $this->view('admin/coupon/index', ['pageTitle' => 'Quản lý mã khuyến mãi', 'coupons' => $coupons]);
    }

    public function add(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf((string)($_POST['csrf_token'] ?? ''));
            [$data, $errors] = $this->validateCoupon($_POST);
            if ($errors) {
                $this->view('admin/coupon/form', ['pageTitle' => 'Thêm mã khuyến mãi', 'coupon' => $_POST, 'errors' => $errors]);
                return;
            }
            Coupon::insert($data);
            flash('success', 'Đã thêm mã khuyến mãi.');
            $this->redirect('admin/coupon');
        }
        $this->view('admin/coupon/form', ['pageTitle' => 'Thêm mã khuyến mãi', 'coupon' => [], 'errors' => []]);
    }

    public function edit($id): void {
        $id = (int)$id;
        $coupon = Coupon::find($id);
        if (!$coupon) { $this->abort404(); return; }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf((string)($_POST['csrf_token'] ?? ''));
            [$data, $errors] = $this->validateCoupon($_POST, $id);
            if ($errors) {
                $this->view('admin/coupon/form', ['pageTitle' => 'Sửa mã khuyến mãi', 'coupon' => $_POST + ['id' => $id], 'errors' => $errors]);
                return;
            }
            Coupon::update($id, $data);
            flash('success', 'Đã cập nhật mã khuyến mãi.');
            $this->redirect('admin/coupon');
        }
        $this->view('admin/coupon/form', ['pageTitle' => 'Sửa mã khuyến mãi', 'coupon' => $coupon, 'errors' => []]);
    }

    public function toggle(): void {
        verify_csrf((string)($_POST['csrf_token'] ?? ''));
        $id = (int)($_POST['id'] ?? 0);
        $coupon = Coupon::find($id);
        if ($coupon) {
            $newStatus = $coupon['status'] === 'active' ? 'inactive' : 'active';
            Coupon::update($id, ['status' => $newStatus]);
            flash('success', $newStatus === 'active' ? 'Đã kích hoạt mã giảm giá.' : 'Đã tạm ngưng mã giảm giá.');
        }
        $this->redirect('admin/coupon');
    }

    private function validateCoupon(array $input, ?int $excludeId = null): array {
        $errors = [];
        $code = strtoupper(trim((string)($input['code'] ?? '')));
        if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) {
            $errors[] = 'Mã phải dài 3–50 ký tự, chỉ gồm chữ in hoa, số, dấu gạch ngang hoặc gạch dưới.';
        } elseif (Coupon::codeExists($code, $excludeId)) {
            $errors[] = 'Mã giảm giá đã tồn tại.';
        }

        $type = (string)($input['type'] ?? '');
        if (!in_array($type, ['percent', 'fixed'], true)) $errors[] = 'Loại giảm giá không hợp lệ.';
        $value = filter_var($input['value'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($value === false || $value <= 0) $errors[] = 'Giá trị giảm phải lớn hơn 0.';
        if ($type === 'percent' && $value !== false && $value > 100) $errors[] = 'Giảm theo phần trăm không được vượt quá 100%.';

        $minOrder = filter_var($input['min_order'] ?? 0, FILTER_VALIDATE_FLOAT);
        if ($minOrder === false || $minOrder < 0) $errors[] = 'Giá trị đơn hàng tối thiểu không hợp lệ.';
        $maxRaw = trim((string)($input['max_discount'] ?? ''));
        $maxDiscount = $maxRaw === '' ? null : filter_var($maxRaw, FILTER_VALIDATE_FLOAT);
        if ($maxRaw !== '' && ($maxDiscount === false || $maxDiscount <= 0)) $errors[] = 'Mức giảm tối đa phải lớn hơn 0 hoặc để trống.';
        if ($type === 'fixed' && $maxRaw !== '') $errors[] = 'Mức giảm tối đa chỉ áp dụng cho mã giảm theo phần trăm.';

        $startDate = (string)($input['start_date'] ?? '');
        $endDate = (string)($input['end_date'] ?? '');
        $validDate = static function(string $date): bool {
            $d = DateTime::createFromFormat('Y-m-d', $date);
            return $d && $d->format('Y-m-d') === $date;
        };
        if (!$validDate($startDate) || !$validDate($endDate)) $errors[] = 'Vui lòng nhập ngày bắt đầu và kết thúc hợp lệ.';
        elseif ($startDate > $endDate) $errors[] = 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.';

        $usageLimit = filter_var($input['usage_limit'] ?? 0, FILTER_VALIDATE_INT);
        if ($usageLimit === false || $usageLimit < 0) $errors[] = 'Số lượt dùng tối đa phải là số nguyên không âm.';
        $status = (string)($input['status'] ?? 'active');
        if (!in_array($status, ['active', 'inactive'], true)) $status = 'active';

        $data = [
            'code' => $code,
            'type' => in_array($type, ['percent', 'fixed'], true) ? $type : 'percent',
            'value' => $value === false ? 0 : $value,
            'min_order' => $minOrder === false ? 0 : $minOrder,
            'max_discount' => $maxDiscount === false ? null : $maxDiscount,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'usage_limit' => $usageLimit === false ? 0 : $usageLimit,
            'status' => $status,
        ];
        return [$data, $errors];
    }
}
