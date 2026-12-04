@php
    $document = view('filament.editors.content-preview-document', [
        'contentKind' => $contentKind,
        'type' => $type ?? '',
        'title' => $title,
        'slug' => $slug,
        'excerpt' => $excerpt,
        'body' => $body,
        'imageUrl' => $imageUrl,
        'sections' => $sections,
        'posts' => $posts ?? [],
        'galleryItems' => $galleryItems ?? [],
        'causes' => $causes ?? [],
        'faqs' => $faqs ?? [],
        'donationOptions' => $donationOptions ?? [],
        'siteDetails' => $siteDetails ?? [],
        'settings' => $settings ?? [],
    ])->render();
@endphp

<div class="live-preview-shell" style="width:100%; min-width:0;">
    <style>
        .live-preview-shell {
            position: relative;
            width: 100%;
        }
        .live-preview-column {
            align-self: flex-start;
        }
        @media (min-width: 1024px) {
            .live-preview-column {
                position: sticky;
                top: 16px;
            }
        }
        .live-preview-shell.preview-expanded {
            position: fixed;
            z-index: 100;
            inset: 18px;
            width: auto;
            min-width: 0;
            padding: 12px;
            border-radius: 16px;
            background: #eef3f8;
            box-shadow: 0 24px 80px rgba(15, 23, 42, .32);
        }
        .live-preview-shell.preview-expanded .live-preview-toolbar {
            position: relative;
            top: auto;
        }
        .live-preview-shell.preview-expanded iframe {
            height: calc(100vh - 96px) !important;
            min-height: 0 !important;
        }
    </style>
    <div class="live-preview-toolbar sticky top-3 z-10 flex min-h-14 flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 shadow-sm">
        <div class="flex h-8 items-center gap-1.5 rounded-lg border border-gray-200 px-2 text-gray-400" aria-hidden="true">
            <span class="h-2.5 w-2.5 rounded-full bg-red-300"></span>
            <span class="h-2.5 w-2.5 rounded-full bg-amber-300"></span>
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-300"></span>
        </div>
        <span class="hidden text-xs font-bold uppercase tracking-wide text-gray-500 sm:inline">Live preview</span>
        <span class="min-w-[12rem] flex-1 truncate rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 font-mono text-xs text-gray-700"
            aria-label="Preview URL">{{ $previewUrl ?? 'URL will appear when a slug is entered.' }}</span>
        @if (! empty($previewUrl))
            <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
                class="inline-flex h-9 items-center rounded-lg border border-gray-200 px-3 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                Open public page
            </a>
        @endif
        <button type="button"
            class="live-preview-expand inline-flex h-9 items-center rounded-lg border border-gray-200 px-3 text-xs font-semibold text-gray-700 hover:bg-gray-50"
            aria-expanded="false">
            Expand preview
        </button>
        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Unsaved changes</span>
    </div>
    <iframe
        title="Live content preview"
        srcdoc="{{ $document }}"
        sandbox="allow-same-origin"
        referrerpolicy="no-referrer"
        style="display:block;width:100%;height:clamp(240px,56vh,560px);border:1px solid #e5e7eb;border-radius:12px;background:#fff;"
    ></iframe>
    <script>
        (() => {
            const shell = document.currentScript?.parentElement;
            if (! shell) return;
            const button = shell.querySelector('.live-preview-expand');
            if (button) {
                button.addEventListener('click', () => {
                    const expanded = shell.classList.toggle('preview-expanded');
                    button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    button.textContent = expanded ? 'Close preview' : 'Expand preview';
                });
            }

            const column = shell.closest('.live-preview-column');
            if (! column) return;

            let layout = null;
            let isFixed = false;

            const clearFixedPosition = () => {
                column.classList.remove('preview-stuck');
                column.style.removeProperty('position');
                column.style.removeProperty('top');
                column.style.removeProperty('left');
                column.style.removeProperty('width');
                column.style.removeProperty('box-sizing');
                column.style.removeProperty('z-index');
                isFixed = false;
            };

            const captureLayout = () => {
                const rect = column.getBoundingClientRect();
                layout = {
                    top: rect.top + window.scrollY,
                    left: rect.left,
                    width: rect.width,
                    height: rect.height,
                };
            };

            const updateStickyPosition = () => {
                if (window.innerWidth < 1024 || shell.classList.contains('preview-expanded')) {
                    if (isFixed) clearFixedPosition();
                    layout = null;
                    return;
                }

                if (! layout) captureLayout();

                const parentRect = column.parentElement?.getBoundingClientRect();
                const parentBottom = parentRect
                    ? parentRect.bottom + window.scrollY
                    : layout.top + layout.height;
                const height = column.getBoundingClientRect().height;
                const shouldStick =
                    window.scrollY >= layout.top - 16 &&
                    window.scrollY + height + 16 <= parentBottom;

                if (shouldStick && ! isFixed) {
                    column.classList.add('preview-stuck');
                    column.style.position = 'fixed';
                    column.style.top = '16px';
                    column.style.left = `${layout.left}px`;
                    column.style.width = `${layout.width}px`;
                    column.style.boxSizing = 'border-box';
                    column.style.zIndex = '40';
                    isFixed = true;
                } else if (! shouldStick && isFixed) {
                    clearFixedPosition();
                    layout = null;
                }
            };

            window.addEventListener('scroll', updateStickyPosition, { passive: true });
            window.addEventListener('resize', () => {
                if (isFixed) clearFixedPosition();
                layout = null;
                updateStickyPosition();
            });
        })();
    </script>
</div>
