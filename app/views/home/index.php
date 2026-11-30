<?php
/**
 * PolyMee - Home View (Unslopped & Crafted)
 * Danh sách sự kiện, bộ lọc tìm kiếm & chỉ số tổng quan
 */
declare(strict_types=1);
?>

<!-- Hero Section -->
<section class="bg-[#FAFAFC] text-slate-900 pt-10 pb-16 px-4 sm:px-6 lg:px-8 border-b border-slate-200/80">
    <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            
            <!-- Left: Copy & Actions -->
            <div class="lg:col-span-7 space-y-5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-slate-100 text-slate-700 text-xs font-medium border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                    <span>FPT Polytechnic • Cổng điều phối sự kiện</span>
                </div>
                
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-slate-900 tracking-tight leading-tight">
                    Điều phối ca trực &<br>
                    Cộng tác viên sinh viên
                </h1>
                
                <p class="text-base text-slate-600 max-w-2xl leading-relaxed">
                    Nền tảng chính thức hỗ trợ sinh viên FPT Polytechnic đăng ký ca trực sự kiện, ngăn chặn trùng lịch bằng thuật toán phân đoạn thời gian (Interval Collision) và nghiệm thu minh chứng số.
                </p>

                <!-- Actions -->
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="#eventListSection" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold transition-colors shadow-xs">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        <span>Khám phá ca trực</span>
                    </a>
                    <button type="button" onclick="toggleAiWidget()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold border border-slate-300 transition-colors shadow-xs">
                        <i class="fa-regular fa-comment-dots text-slate-500"></i>
                        <span>Hỏi Trợ lý AI</span>
                    </button>
                </div>
            </div>

            <!-- Right: Stats Metric Cards -->
            <div class="lg:col-span-5 grid grid-cols-2 gap-3.5">
                <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-medium">Tổng sự kiện</span>
                        <div class="w-7 h-7 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center text-xs">
                            <i class="fa-regular fa-calendar"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums"><?= number_format($stats['total_events'] ?? 0) ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">Đang diễn ra học kỳ</div>
                </div>

                <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-medium">Tổng ca trực</span>
                        <div class="w-7 h-7 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center text-xs">
                            <i class="fa-regular fa-clock"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums"><?= number_format($stats['total_shifts'] ?? 0) ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">Khung giờ hoạt động</div>
                </div>

                <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-medium">Tỷ lệ lấp đầy</span>
                        <div class="w-7 h-7 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-chart-pie"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-emerald-600 font-mono tabular-nums"><?= $stats['fill_rate_percent'] ?? 0 ?>%</div>
                    <div class="text-[11px] text-slate-500 mt-1">Chỉ tiêu phân bổ</div>
                </div>

                <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-medium">Cộng tác viên</span>
                        <div class="w-7 h-7 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 font-mono tabular-nums"><?= number_format($stats['active_collaborators'] ?? 0) ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">Sinh viên FPoly</div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Search & Filter Container -->
<section id="eventListSection" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 relative z-20">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
        <form method="GET" action="/" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            
            <!-- Search Keyword Input -->
            <div class="md:col-span-6 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </div>
                <input type="text" name="keyword" value="<?= htmlspecialchars($filterKeyword ?? '') ?>" placeholder="Tìm kiếm theo tên sự kiện, chủ đề..." class="w-full pl-9 pr-4 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 placeholder-slate-400">
            </div>

            <!-- Location Dropdown -->
            <div class="md:col-span-4 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-location-dot text-xs"></i>
                </div>
                <select name="location_id" class="w-full pl-9 pr-8 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 bg-white text-slate-700">
                    <option value="">Tất cả địa điểm / Hội trường</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= $loc['id'] ?>" <?= (isset($filterLocation) && (int)$filterLocation === (int)$loc['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($loc['name']) ?> (Sức chứa: <?= $loc['capacity'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Submit Button & Reset -->
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="w-full py-2 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition-colors flex items-center justify-center gap-2">
                    <i class="fa-solid fa-filter text-xs"></i>
                    <span>Lọc</span>
                </button>
                <?php if (!empty($filterKeyword) || !empty($filterLocation)): ?>
                    <a href="/" class="p-2 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 transition-colors" title="Đặt lại bộ lọc">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                    </a>
                <?php endif; ?>
            </div>

        </form>
    </div>
</section>

<!-- Event Grid List -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-xl font-bold text-slate-900 tracking-tight">Sự kiện sắp diễn ra</h2>
            <p class="text-xs text-slate-500 mt-0.5">Chọn sự kiện để xem phân rã ca trực và đăng ký nhận ca</p>
        </div>
        <div class="text-xs text-slate-600 font-medium bg-slate-100 px-2.5 py-1 rounded-md border border-slate-200 font-mono">
            <?= count($events) ?> sự kiện
        </div>
    </div>

    <?php if (empty($events)): ?>
        <div class="bg-white rounded-xl border border-dashed border-slate-300 p-12 text-center">
            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto mb-3 text-lg">
                <i class="fa-solid fa-calendar-xmark"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800 mb-1">Không tìm thấy sự kiện phù hợp</h3>
            <p class="text-xs text-slate-500 mb-4 max-w-sm mx-auto">Vui lòng thử từ khóa khác hoặc bỏ chọn bộ lọc để xem toàn bộ sự kiện hiện có.</p>
            <a href="/" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition-colors">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Xem tất cả sự kiện</span>
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($events as $event): ?>
                <?php
                $target = (int)($event['total_target_qty'] ?? 1);
                $approved = (int)($event['total_approved_qty'] ?? 0);
                $percent = $target > 0 ? min(100, round(($approved / $target) * 100)) : 0;
                $startDate = date('d/m/Y', strtotime($event['start_time']));
                $startTime = date('H:i', strtotime($event['start_time']));
                $endTime = date('H:i', strtotime($event['end_time']));
                ?>
                <div class="bg-white rounded-xl border border-slate-200 shadow-xs hover:border-slate-300 transition-colors flex flex-col overflow-hidden">
                    
                    <!-- Event Banner Image / Fallback Header -->
                    <div class="relative h-44 bg-slate-900 overflow-hidden">
                        <?php if (!empty($event['banner_url']) && str_starts_with($event['banner_url'], 'http')): ?>
                            <img src="<?= htmlspecialchars($event['banner_url']) ?>" alt="<?= htmlspecialchars($event['title']) ?>" class="w-full h-full object-cover opacity-90">
                        <?php else: ?>
                            <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 bg-slate-900 p-6 text-center">
                                <i class="fa-regular fa-calendar-check text-3xl text-slate-500 mb-2"></i>
                                <span class="text-xs font-medium text-slate-400">FPT Polytechnic Event</span>
                            </div>
                        <?php endif; ?>

                        <!-- Floating Badges -->
                        <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-white/95 text-slate-900 shadow-2xs">
                                <i class="fa-regular fa-calendar mr-1 text-slate-600"></i><?= $startDate ?>
                            </span>
                        </div>
                        <div class="absolute top-2.5 right-2.5">
                            <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-900/80 text-white shadow-2xs">
                                <?= htmlspecialchars($event['status'] ?? 'Published') ?>
                            </span>
                        </div>

                        <!-- Location overlay bar -->
                        <div class="absolute bottom-0 inset-x-0 bg-slate-950/70 p-2 text-white">
                            <div class="flex items-center gap-1.5 text-xs">
                                <i class="fa-solid fa-location-dot text-slate-400"></i>
                                <span class="font-medium truncate"><?= htmlspecialchars($event['location_name'] ?? 'Khuôn viên FPoly') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-4 flex-grow flex flex-col justify-between">
                        <div>
                            <!-- Time Range -->
                            <div class="text-xs font-medium text-slate-500 mb-1 flex items-center gap-1.5">
                                <i class="fa-regular fa-clock"></i>
                                <span><?= $startTime ?> - <?= $endTime ?></span>
                            </div>

                            <!-- Title -->
                            <h3 class="text-base font-semibold text-slate-900 hover:text-orange-600 transition-colors line-clamp-2 leading-snug mb-1.5">
                                <a href="/event/detail/<?= $event['id'] ?>">
                                    <?= htmlspecialchars($event['title']) ?>
                                </a>
                            </h3>

                            <!-- Short Description -->
                            <p class="text-xs text-slate-500 line-clamp-2 mb-3 leading-relaxed">
                                <?= htmlspecialchars($event['description'] ?? 'Chương trình phối hợp cộng tác viên sinh viên FPT Polytechnic.') ?>
                            </p>
                        </div>

                        <!-- Progress & Shifts breakdown -->
                        <div class="pt-3 border-t border-slate-100">
                            <div class="flex items-center justify-between text-xs text-slate-600 mb-1.5">
                                <span class="font-normal flex items-center gap-1">
                                    <i class="fa-solid fa-users text-slate-400 text-[11px]"></i>
                                    <span>Đã tuyển: <strong class="font-semibold text-slate-800"><?= $approved ?></strong>/<?= $target ?> CTV</span>
                                </span>
                                <span class="font-mono text-xs <?= $percent >= 100 ? 'text-rose-600 font-semibold' : 'text-slate-700 font-medium' ?>">
                                    <?= $percent ?>%
                                </span>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden mb-3">
                                <div class="bg-orange-500 h-1.5 rounded-full" style="width: <?= $percent ?>%"></div>
                            </div>

                            <!-- CTA Button -->
                            <a href="/event/detail/<?= $event['id'] ?>" class="w-full py-2 px-3 rounded-lg bg-slate-900 hover:bg-orange-600 text-white text-xs font-semibold text-center block transition-colors shadow-2xs flex items-center justify-center gap-1.5">
                                <span>Xem chi tiết &amp; Đăng ký ca</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
