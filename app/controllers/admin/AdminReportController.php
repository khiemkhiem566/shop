<?php
class AdminReportController extends AdminController {
    public function dashboard(): void {
        $from=date('Y-m-d',strtotime('-13 days'));
        $to=date('Y-m-d');
        $revenue=ReportService::revenueByDay($from,$to);
        $this->view('admin/report/dashboard',[
            'pageTitle'=>'Báo cáo & thống kê',
            'revenueByDay'=>$revenue,
            'ordersByStatus'=>ReportService::ordersByStatus(),
            'topProducts'=>ReportService::topSellingProducts(5),
            'lowStock'=>ReportService::lowStockProducts(5,10),
            'revenueTotal'=>array_sum(array_map(static fn($r)=>(float)$r['revenue'],$revenue)),
        ]);
    }
    public function imageAudit(): void {
        $this->view('admin/report/imageAudit',['pageTitle'=>'Rà soát ảnh sản phẩm','audit'=>ReportService::imageAudit()]);
    }
}
