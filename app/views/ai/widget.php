<?php
/**
 * PolyMee - AI Assistant Floating Widget (Unslopped & Standardized)
 * Trợ lý ảo tương tác ngôn ngữ tự nhiên và tự động Function Calling
 */
declare(strict_types=1);
?>

<!-- Floating Trigger Button (Bottom Right) -->
<div id="aiWidgetLauncher" class="fixed bottom-6 right-6 z-50">
    <button type="button" onclick="toggleAiWidget()" class="flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shadow-lg border border-slate-700/60 transition-colors">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <div class="w-5 h-5 rounded-full bg-white/10 flex items-center justify-center">
            <i class="fa-regular fa-comment-dots text-xs"></i>
        </div>
        <span>Trợ lý PolyMee</span>
    </button>
</div>

<!-- Floating AI Chat Window -->
<div id="aiChatDialog" class="hidden fixed bottom-6 right-6 z-50 w-full sm:w-96 max-w-[calc(100vw-2rem)] h-[560px] bg-white rounded-2xl shadow-lg border border-slate-200 flex flex-col overflow-hidden">
    
    <!-- Chat Header -->
    <div class="bg-slate-50 p-3.5 text-slate-900 flex items-center justify-between border-b border-slate-200">
        <div class="flex items-center gap-3">
            <div class="relative">
                <div class="w-8 h-8 rounded-lg bg-orange-600 flex items-center justify-center text-white font-bold text-xs shadow-2xs">
                    <i class="fa-regular fa-comment-dots"></i>
                </div>
                <span class="w-2 h-2 rounded-full bg-emerald-500 border border-white absolute -bottom-0.5 -right-0.5"></span>
            </div>
            <div>
                <div class="flex items-center gap-1.5">
                    <h3 class="font-bold text-xs text-slate-900">Trợ lý PolyMee</h3>
                    <span class="px-1.5 py-0.2 rounded text-[10px] font-medium bg-slate-200 text-slate-700">AI</span>
                </div>
                <p class="text-[11px] text-slate-500 flex items-center gap-1">
                    <span>Hỗ trợ tra cứu &amp; điều phối ca trực</span>
                </p>
            </div>
        </div>

        <button type="button" onclick="toggleAiWidget()" class="text-slate-400 hover:text-slate-700 p-1 rounded-md transition-colors" title="Đóng">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>

    <!-- Quick Action Pills Bar -->
    <div class="bg-slate-50 border-b border-slate-200 px-3 py-2 flex items-center gap-1.5 overflow-x-auto text-[11px] no-scrollbar">
        <button type="button" onclick="sendQuickPrompt('Tôi cần làm gì hôm nay?')" class="flex-shrink-0 px-2.5 py-1 rounded-md bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-medium transition-colors shadow-2xs flex items-center gap-1">
            <i class="fa-regular fa-clipboard text-slate-500"></i>
            <span>Lịch trực hôm nay?</span>
        </button>
        <button type="button" onclick="sendQuickPrompt('Hướng dẫn nộp ảnh minh chứng hiện trường')" class="flex-shrink-0 px-2.5 py-1 rounded-md bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-medium transition-colors shadow-2xs flex items-center gap-1">
            <i class="fa-regular fa-image text-slate-500"></i>
            <span>Nộp minh chứng?</span>
        </button>
        <button type="button" onclick="sendQuickPrompt('https://drive.google.com/drive/folders/1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs')" class="flex-shrink-0 px-2.5 py-1 rounded-md bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-medium transition-colors shadow-2xs flex items-center gap-1">
            <i class="fa-brands fa-google-drive text-emerald-600"></i>
            <span>Demo nộp link Drive</span>
        </button>
    </div>

    <!-- Messages Container -->
    <div id="aiChatMessages" class="flex-grow p-4 overflow-y-auto space-y-3 bg-white text-xs">
        
        <!-- Welcome Message from Assistant -->
        <div class="flex items-start gap-2.5">
            <div class="w-6 h-6 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0 text-xs mt-0.5">
                <i class="fa-regular fa-comment-dots"></i>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl rounded-tl-sm border border-slate-200 shadow-2xs max-w-[85%] text-slate-800 space-y-1.5">
                <p>Xin chào <strong><?= htmlspecialchars($currentUser['full_name']) ?></strong>. Tôi là Trợ lý PolyMee.</p>
                <p class="text-slate-600">Tôi có thể hỗ trợ bạn:</p>
                <ul class="list-disc list-inside space-y-0.5 text-slate-600 pl-1">
                    <li>Tra cứu nhiệm vụ và ca trực sự kiện.</li>
                    <li>Tự động nhận diện và nộp link Google Drive nghiệm thu media.</li>
                    <li>Hướng dẫn nộp ảnh hiện trường và lập hợp đồng điện tử.</li>
                </ul>
            </div>
        </div>

    </div>

    <!-- Typing Loader Indicator -->
    <div id="aiTypingIndicator" class="hidden px-4 py-2 bg-slate-50 flex items-center gap-2 text-slate-400 text-xs border-t border-slate-100">
        <div class="w-5 h-5 rounded-md bg-slate-100 text-slate-500 flex items-center justify-center text-[10px]">
            <i class="fa-regular fa-comment-dots"></i>
        </div>
        <div class="flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce"></span>
            <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce [animation-delay:0.2s]"></span>
            <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce [animation-delay:0.4s]"></span>
            <span class="text-[11px] text-slate-500 ml-1">Đang xử lý dữ liệu...</span>
        </div>
    </div>

    <!-- Input Footer -->
    <div class="p-3 bg-white border-t border-slate-200">
        <form id="aiChatForm" onsubmit="handleAiChatSubmit(event)" class="flex items-center gap-2">
            <input 
                type="text" 
                id="aiUserInput" 
                placeholder="Nhập câu hỏi hoặc dán link Google Drive..." 
                autocomplete="off"
                class="flex-grow px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 transition-colors"
            >
            <button 
                type="submit" 
                id="btnSendAi"
                class="w-8 h-8 rounded-lg bg-slate-900 hover:bg-slate-800 text-white flex items-center justify-center flex-shrink-0 transition-colors"
                title="Gửi"
            >
                <i class="fa-solid fa-paper-plane text-xs"></i>
            </button>
        </form>
    </div>

</div>
