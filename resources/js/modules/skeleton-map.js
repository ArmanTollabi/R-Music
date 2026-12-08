// نگاشت آدرس صفحه ← شناسه‌ی قالب اسکلت (قالب‌ها در components/site/skeleton.blade.php هستند).
// هر نوع صفحه اسکلت مخصوص خودش را دارد؛ آدرس ناشناخته به اسکلت پیش‌فرض (skeleton-grid) می‌رود.

export const DEFAULT_SKELETON = 'skeleton-grid';

/** @param {string} pathname مثل /songs/abc یا /artists/x/songs */
export function skeletonTemplateId(pathname) {
    const parts = pathname.split('/').filter(Boolean);
    const [section, , third] = parts;

    if (parts.length === 0) return 'skeleton-home';

    switch (section) {
        case 'songs':
            return parts.length === 1 ? 'skeleton-songs' : 'skeleton-song';
        case 'albums':
            return parts.length === 1 ? 'skeleton-listing' : 'skeleton-album';
        case 'artists':
            if (parts.length === 1) return 'skeleton-artists';
            return third === 'songs' ? 'skeleton-listing' : 'skeleton-artist';
        case 'categories':
            return parts.length === 1 ? 'skeleton-categories' : 'skeleton-category';
        case 'playlists':
            return parts.length === 1 ? 'skeleton-playlists' : 'skeleton-playlist';
        case 'radio':
            return 'skeleton-radio';
        case 'search':
            return 'skeleton-listing';
        default:
            return DEFAULT_SKELETON;
    }
}
