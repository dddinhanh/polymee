<?php
/**
 * PolyMee - Footer Layout
 */
declare(strict_types=1);
?>
</main>

<!-- Footer -->
<footer class="bg-[#FAFAFC] text-[#6E6E73] text-sm mt-16 border-t border-[#E5E5EA]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
            <!-- Brand Column -->
            <div class="md:col-span-1">
                <div class="flex items-center gap-2 mb-3">
                    <div class="w-8 h-8 rounded-lg bg-fpoly-primary flex items-center justify-center text-[#1D1D1F] font-bold">
                        <i class="fa-solid fa-calendar-check text-sm"></i>
                    </div>
                    <span class="font-bold text-[#1D1D1F] text-lg tracking-tight">Poly<span class="text-fpoly-primary">Mee</span></span>
                </div>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Hệ thống số hóa quản trị sự kiện & điều phối cộng tác viên sinh viên FPT Polytechnic tích hợp Trợ lý Trí tuệ Nhân tạo và Nghiệm thu minh chứng điện tử.
                </p>
                <div class="mt-4 flex items-center gap-2 text-xs text-slate-500">
                    <span class="px-2 py-0.5 rounded bg-[#E5E5EA] text-[#1D1D1F] font-mono">PHP 8.2 MVC</span>
                    <span class="px-2 py-0.5 rounded bg-[#E5E5EA] text-[#1D1D1F] font-mono">PDO Prepared</span>
                </div>
            </div>

            <!-- Group Info Column -->
            <div>
                <h4 class="text-slate-900 text-xs font-semibold mb-3">Thành viên nhóm dự án</h4>
                <ul class="space-y-1.5 text-xs text-slate-400">
                    <li class="flex items-center gap-2">
                        <i class="fa-solid fa-user-graduate text-orange-400 text-[10px]"></i>
                        <span>Đinh Nguyễn Phương Anh (PI03084)</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i class="fa-solid fa-user-graduate text-slate-500 text-[10px]"></i>
                        <span>Lê Đức Mạnh (PI03067)</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i class="fa-solid fa-user-graduate text-slate-500 text-[10px]"></i>
                        <span>Hoàng Minh Luận (PI03015)</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i class="fa-solid fa-user-graduate text-slate-500 text-[10px]"></i>
                        <span>Dương Ngọc Hân (PI02895)</span>
                    </li>
                </ul>
            </div>

            <!-- Academic Info Column -->
            <div>
                <h4 class="text-slate-900 text-xs font-semibold mb-3">Thông tin học phần</h4>
                <ul class="space-y-1.5 text-xs text-slate-400">
                    <li><strong>Môn học:</strong> WEB212 - Phát triển dự án website với AI</li>
                    <li><strong>Đánh giá GĐ2:</strong> <span class="text-emerald-600 font-semibold">9.0 – 9.5 (Dẫn đầu lớp)</span></li>
                    <li><strong>Cơ sở:</strong> <?= FPOLY_CAMPUS ?></li>
                    <li><strong>Giảng viên:</strong> Thầy Phan Hoàng Khải</li>
                    <li class="pt-1">
                        <span class="text-slate-500">Báo cáo chính thức:</span>
                        <div class="flex gap-2 mt-1">
                            <a href="/docs/baocaov2.pdf" target="_blank" class="text-orange-600 hover:underline font-medium"><i class="fa-solid fa-file-pdf me-1"></i>Bản PDF</a>
                            <span class="text-slate-300">|</span>
                            <a href="/docs/baocaov2.docx" download class="text-blue-600 hover:underline font-medium"><i class="fa-solid fa-file-word me-1"></i>Bản Word</a>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- Technology Features -->
            <div>
                <h4 class="text-slate-900 text-xs font-semibold mb-3">Tính năng nổi bật</h4>
                <div class="flex flex-wrap gap-1.5">
                    <span class="px-2.5 py-1 rounded-md text-[11px] bg-white text-slate-700 border border-slate-200">Interval Collision</span>
                    <span class="px-2.5 py-1 rounded-md text-[11px] bg-white text-slate-700 border border-slate-200">Hợp Đồng Điện Tử HDNT</span>
                    <span class="px-2.5 py-1 rounded-md text-[11px] bg-white text-slate-700 border border-slate-200">AI Function Calling</span>
                    <span class="px-2.5 py-1 rounded-md text-[11px] bg-white text-slate-700 border border-slate-200">Google Drive Parser</span>
                    <span class="px-2.5 py-1 rounded-md text-[11px] bg-white text-slate-700 border border-slate-200">Audit Trail 100%</span>
                </div>
            </div>
        </div>

        <div class="pt-8 border-t border-slate-200 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500 gap-4">
            <p>© <?= date('Y') ?> PolyMee. Dự án thực hành FPT Polytechnic cơ sở Đồng Nai. Bản quyền thuộc về Nhóm sinh viên thực hiện.</p>
            <div class="flex items-center gap-4">
                <a href="/" class="hover:text-slate-300 transition">Trang chủ</a>
                <span>•</span>
                <a href="/shift/myShifts" class="hover:text-slate-300 transition">Lịch làm việc</a>
                <span>•</span>
                <a href="/admin/dashboard" class="hover:text-slate-300 transition">Quản trị</a>
            </div>
        </div>
    </div>
</footer>

<!-- PolyMee JavaScript App Bundle -->
<?php $pubDirFooter = realpath(__DIR__ . '/../../../public') ?: (__DIR__ . '/../../../public'); ?>
<script src="/assets/js/app.js?v=<?= @filemtime($pubDirFooter . '/assets/js/app.js') ?: 1 ?>"></script>
</body>
</html>
