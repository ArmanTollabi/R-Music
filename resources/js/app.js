// نقطه‌ی ورود جاوااسکریپت سایت.
// ماژول‌ها با import اینجا اضافه می‌شوند و نیازی به ثبت جدا در vite.config.js ندارند.
import { mount } from './modules/page';
import { initPjax } from './modules/pjax';
import './modules/password-toggle';
import './modules/confirm-modal';
import './modules/notice-modal';
import './modules/auth-modal';
import './modules/toast';
import './modules/multi-picker';
import './modules/count-up';
import './modules/image-upload';
import './modules/audio-upload';
import './modules/archive-upload';
import './modules/album-tracks';
import './modules/schedule';
import './modules/comment-modal';
import './modules/nav';
import './modules/carousel';
import './modules/search';
import './modules/radio';
import './modules/like';
import './modules/comments';
import './modules/playlist-form';
import './modules/profile-form';
import './modules/dashboard-playlists';
import './modules/playlist-picker';
import './modules/playlist-player';
import './modules/song-play';
import './modules/player/player-bar';
import './modules/admin-nav';
import './modules/responsive-table';

// نمودارها فقط در صفحه‌ی آمار لازم‌اند؛ کتابخانه‌ی Chart.js فقط همان‌جا بارگذاری می‌شود.
if (document.querySelector('canvas[data-activity], canvas[data-comments]')) {
    import('./modules/stats-charts');
}

// ماژول‌های ثبت‌شده با onPage روی صفحه‌ی فعلی اجرا می‌شوند؛ بعد از هر ناوبری PJAX دوباره روی محتوای تازه.
mount(document);

// ناوبری بدون بارگذاری کامل بین صفحه‌های عمومی تا نوار پخش و موسیقی قطع نشود (modules/pjax.js).
if (document.querySelector('meta[name="site-pjax"][content="1"]')) {
    initPjax();
}
