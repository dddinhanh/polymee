<?php
/**
 * PolyMee - PageController
 * Các trang thông tin công khai: Giới thiệu, Liên hệ, Chính sách bảo mật, Điều khoản sử dụng
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';

class PageController extends BaseController
{
    public function index(): void
    {
        $this->about();
    }

    public function about(): void
    {
        $this->renderPublic('about', 'Giới thiệu PolyMee - Hệ thống điều phối sự kiện FPoly Đồng Nai', 'Tìm hiểu về nền tảng PolyMee, đơn vị phát triển và mục tiêu số hóa quản lý sự kiện, ca trực cộng tác viên tại FPT Polytechnic Đồng Nai.', '/page/about');
    }

    public function contact(): void
    {
        $this->renderPublic('contact', 'Liên hệ hỗ trợ - PolyMee FPT Polytechnic', 'Thông tin liên hệ ban điều phối PolyMee tại FPT Polytechnic Đồng Nai: email hotro@polymee.edu.vn và tổng đài hỗ trợ 1900 2640.', '/page/contact');
    }

    public function privacy(): void
    {
        $this->renderPublic('privacy', 'Chính sách bảo mật - PolyMee FPT Polytechnic', 'Chính sách bảo mật thông tin cá nhân, hồ sơ cộng tác viên, mục đích sử dụng và thời gian lưu trữ dữ liệu trên hệ thống PolyMee.', '/page/privacy');
    }

    public function terms(): void
    {
        $this->renderPublic('terms', 'Điều khoản sử dụng - PolyMee FPT Polytechnic', 'Điều khoản sử dụng hệ thống PolyMee, quyền và nghĩa vụ của sinh viên cộng tác viên, giảng viên và cán bộ hành chính FPT Polytechnic.', '/page/terms');
    }

    private function renderPublic(string $activePage, string $title, string $description, string $canonicalPath): void
    {
        $this->view('pages/public_info', [
            'activePage' => $activePage,
            'pageTitle' => $title,
            'pageDescription' => $description,
            'canonicalPath' => $canonicalPath,
        ]);
    }
}
