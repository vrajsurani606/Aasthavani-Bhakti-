@extends('layouts.admin')

@section('title', $page->title . ' — Legal CMS')
@section('header_title', $page->title)

@section('content')
<style>
    .rte-shell {
        border: 1px solid var(--border-subtle);
        border-radius: 12px;
        overflow: hidden;
        background: var(--bg-input);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .rte-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.35rem;
        padding: 0.6rem 0.85rem;
        background: var(--bg-subtle);
        border-bottom: 1px solid var(--border-subtle);
    }
    .rte-group {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding-right: 0.45rem;
        margin-right: 0.2rem;
        border-right: 1px solid var(--border-subtle);
    }
    .rte-group:last-of-type {
        border-right: none;
        padding-right: 0;
        margin-right: 0;
    }
    .rte-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 0 0.5rem;
        border-radius: 7px;
        border: 1px solid transparent;
        background: transparent;
        color: var(--text-heading);
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .rte-btn:hover {
        background: var(--bg-surface);
        border-color: var(--border-subtle);
    }
    .rte-btn.is-active {
        background: rgba(217, 119, 6, 0.14);
        border-color: rgba(217, 119, 6, 0.45);
        color: var(--gold-primary);
    }
    .rte-select {
        height: 32px;
        padding: 0 0.55rem;
        border-radius: 7px;
        border: 1px solid var(--border-subtle);
        background: var(--bg-surface);
        color: var(--text-heading);
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        outline: none;
    }
    .rte-mode-tabs {
        margin-left: auto;
        display: inline-flex;
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 8px;
        padding: 2px;
        gap: 2px;
    }
    .rte-mode-btn {
        border: none;
        background: transparent;
        color: var(--text-sub);
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.3rem 0.65rem;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .rte-mode-btn.is-active {
        background: var(--gold-primary);
        color: #fff;
    }
    .rte-canvas {
        min-height: 400px;
        max-height: 620px;
        overflow-y: auto;
        padding: 1.35rem 1.5rem;
        color: var(--text-heading);
        font-size: 0.95rem;
        line-height: 1.7;
        outline: none;
    }
    .rte-canvas h1, .rte-preview h1 { font-size: 1.55rem; font-weight: 800; margin: 1.1rem 0 0.55rem; line-height: 1.3; }
    .rte-canvas h2, .rte-preview h2 { font-size: 1.25rem; font-weight: 800; margin: 1.1rem 0 0.5rem; line-height: 1.35; }
    .rte-canvas h3, .rte-preview h3 { font-size: 1.05rem; font-weight: 700; margin: 0.9rem 0 0.4rem; line-height: 1.4; }
    .rte-canvas p, .rte-preview p { margin: 0.55rem 0; }
    .rte-canvas ul, .rte-preview ul { list-style: disc; padding-left: 1.45rem; margin: 0.55rem 0; }
    .rte-canvas ol, .rte-preview ol { list-style: decimal; padding-left: 1.45rem; margin: 0.55rem 0; }
    .rte-canvas li, .rte-preview li { margin: 0.25rem 0; }
    .rte-canvas blockquote, .rte-preview blockquote {
        border-left: 3px solid var(--gold-primary);
        padding: 0.4rem 0.9rem;
        margin: 0.75rem 0;
        background: var(--bg-subtle);
        border-radius: 0 8px 8px 0;
        color: var(--text-sub);
    }
    .rte-canvas a, .rte-preview a { color: #2563EB; text-decoration: underline; }
    .rte-canvas hr, .rte-preview hr { border: none; border-top: 1px solid var(--border-subtle); margin: 1rem 0; }
    .rte-canvas table, .rte-preview table { width: 100%; border-collapse: collapse; margin: 0.85rem 0; font-size: 0.88rem; }
    .rte-canvas th, .rte-canvas td, .rte-preview th, .rte-preview td {
        border: 1px solid var(--border-subtle);
        padding: 0.5rem 0.7rem;
        text-align: left;
    }
    .rte-canvas th, .rte-preview th { background: var(--bg-subtle); font-weight: 700; }
    .rte-source {
        display: none;
        width: 100%;
        min-height: 400px;
        padding: 1.15rem 1.35rem;
        border: none;
        background: var(--bg-input);
        color: var(--text-heading);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.84rem;
        line-height: 1.6;
        outline: none;
        resize: vertical;
    }
    .rte-preview {
        display: none;
        min-height: 400px;
        max-height: 620px;
        overflow-y: auto;
        padding: 1.35rem 1.5rem;
        background: var(--bg-surface);
        color: var(--text-heading);
        font-size: 0.95rem;
        line-height: 1.7;
    }
    .rte-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 0.9rem;
        background: var(--bg-subtle);
        border-top: 1px solid var(--border-subtle);
        font-size: 0.75rem;
        color: var(--text-sub);
    }
    .rte-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.5);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .rte-modal-backdrop.is-open { display: flex; }
</style>

@if(session('success'))
    <div style="background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: #059669; padding: 0.85rem 1.1rem; border-radius: 10px; margin-bottom: 1.2rem; font-weight: 600;">
        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
    </div>
@endif
@if($errors->any())
    <div style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #DC2626; padding: 0.85rem 1.1rem; border-radius: 10px; margin-bottom: 1.2rem;">
        <i class="fa-solid fa-triangle-exclamation"></i> {{ $errors->first() }}
    </div>
@endif

<div class="glass-card" style="margin-bottom: 1.25rem;">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.85rem;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem;">
            <span style="font-size: 1.08rem; font-weight: 800; color: var(--text-heading);">{{ $page->title }}</span>
            @if($page->is_published)
                <span style="font-size: 0.72rem; padding: 0.22rem 0.65rem; border-radius: 999px; background: rgba(16,185,129,0.12); color: #059669; font-weight: 700;">Published</span>
            @else
                <span style="font-size: 0.72rem; padding: 0.22rem 0.65rem; border-radius: 999px; background: rgba(245,158,11,0.15); color: #D97706; font-weight: 700;">Draft</span>
            @endif
            <code id="legalApiUrl" style="font-size: 0.78rem; padding: 0.28rem 0.6rem; border-radius: 7px; background: var(--bg-subtle); border: 1px solid var(--border-subtle);">{{ url('/api/v1/legal-pages/' . $page->slug) }}</code>
            <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('legalApiUrl').textContent.trim()); this.innerHTML='<i class=\'fa-solid fa-check\'></i> Copied';" class="btn-outline-sm" style="font-size: 0.74rem;">
                <i class="fa-regular fa-copy"></i> Copy API
            </button>
        </div>

        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <span style="font-size: 0.76rem; color: var(--text-sub);">
                Updated: {{ $page->updated_at?->format('d M Y H:i') }}
                @if($page->updatedBy) · {{ $page->updatedBy->name }} @endif
            </span>
            <form method="POST" action="{{ route('admin.legal_pages.toggle', $page->id) }}">
                @csrf
                <button type="submit" class="btn-outline-sm">{{ $page->is_published ? 'Move to Draft' : 'Publish Now' }}</button>
            </form>
        </div>
    </div>
</div>

<div class="glass-card">
    <form id="legalPageForm" method="POST" action="{{ route('admin.legal_pages.update', $page->id) }}">
        @csrf
        <div class="admin-form-row">
            <div>
                <label class="admin-label">Page Title *</label>
                <input type="text" name="title" value="{{ old('title', $page->title) }}" required class="admin-control" style="width: 100%;">
            </div>
            <div>
                <label class="admin-label">Effective Date</label>
                <input type="date" name="effective_at" value="{{ old('effective_at', $page->effective_at?->toDateString()) }}" class="admin-control" style="width: 100%;">
            </div>
        </div>

        <div class="admin-form-row" style="margin-top: 0.9rem;">
            <div>
                <label class="admin-label">SEO Title</label>
                <input type="text" name="seo_title" value="{{ old('seo_title', $page->seo_title) }}" placeholder="e.g. {{ $page->title }} — Aasthavani" class="admin-control" style="width: 100%;">
            </div>
            <div>
                <label class="admin-label">SEO Description</label>
                <input type="text" name="seo_description" value="{{ old('seo_description', $page->seo_description) }}" placeholder="Short summary for search engines & API metadata" class="admin-control" style="width: 100%;">
            </div>
        </div>

        <div style="margin-top: 1.2rem;">
            <label class="admin-label" style="margin-bottom: 0.45rem;">Page Content *</label>

            <div class="rte-shell">
                <div id="rteToolbar" class="rte-toolbar">
                    <div class="rte-group">
                        <select id="rteHeadingSelect" class="rte-select" title="Text Style">
                            <option value="p">Paragraph</option>
                            <option value="h1">Heading 1</option>
                            <option value="h2">Heading 2</option>
                            <option value="h3">Heading 3</option>
                            <option value="blockquote">Quote</option>
                        </select>
                    </div>

                    <div class="rte-group">
                        <button type="button" class="rte-btn" data-cmd="bold" title="Bold (Ctrl+B)"><i class="fa-solid fa-bold"></i></button>
                        <button type="button" class="rte-btn" data-cmd="italic" title="Italic (Ctrl+I)"><i class="fa-solid fa-italic"></i></button>
                        <button type="button" class="rte-btn" data-cmd="underline" title="Underline (Ctrl+U)"><i class="fa-solid fa-underline"></i></button>
                        <button type="button" class="rte-btn" data-cmd="strikeThrough" title="Strikethrough"><i class="fa-solid fa-strikethrough"></i></button>
                    </div>

                    <div class="rte-group">
                        <button type="button" class="rte-btn" data-cmd="insertUnorderedList" title="Bullet List"><i class="fa-solid fa-list-ul"></i></button>
                        <button type="button" class="rte-btn" data-cmd="insertOrderedList" title="Numbered List"><i class="fa-solid fa-list-ol"></i></button>
                        <button type="button" class="rte-btn" data-cmd="insertHorizontalRule" title="Divider Line"><i class="fa-solid fa-minus"></i></button>
                    </div>

                    <div class="rte-group">
                        <button type="button" class="rte-btn" id="rteOpenLinkModal" title="Insert Link"><i class="fa-solid fa-link"></i></button>
                        <button type="button" class="rte-btn" data-cmd="unlink" title="Remove Link"><i class="fa-solid fa-link-slash"></i></button>
                        <button type="button" class="rte-btn" id="rteInsertTable" title="Insert 3x2 Table"><i class="fa-solid fa-table"></i></button>
                    </div>

                    <div class="rte-group">
                        <button type="button" class="rte-btn" data-cmd="undo" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                        <button type="button" class="rte-btn" data-cmd="redo" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                        <button type="button" class="rte-btn" data-cmd="removeFormat" title="Clear Formatting"><i class="fa-solid fa-eraser"></i></button>
                    </div>

                    <div class="rte-mode-tabs">
                        <button type="button" class="rte-mode-btn is-active" data-mode="visual">Visual</button>
                        <button type="button" class="rte-mode-btn" data-mode="preview">Preview</button>
                        <button type="button" class="rte-mode-btn" data-mode="source">HTML</button>
                    </div>
                </div>

                <div id="rteEditor" class="rte-canvas" contenteditable="true">{!! old('content', $page->content) !!}</div>
                <div id="rtePreview" class="rte-preview"></div>
                <textarea id="rteSource" name="content" class="rte-source" required>{{ old('content', $page->content) }}</textarea>

                <div class="rte-footer">
                    <span id="rteStats">0 words · 0 characters</span>
                    <span><i class="fa-solid fa-shield-halved" style="color: #059669;"></i> XSS-sanitized HTML on save</span>
                </div>
            </div>
        </div>

        <div style="margin-top: 1.2rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; font-weight: 600; cursor: pointer;">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', $page->is_published) ? 'checked' : '' }}>
                Published (Visible in API v1)
            </label>
            <button type="submit" class="btn-gold" style="padding: 0.7rem 1.75rem; font-size: 0.92rem;">
                <i class="fa-solid fa-floppy-disk"></i> Save {{ $page->title }}
            </button>
        </div>
    </form>
</div>

<!-- Insert Link Modal -->
<div id="rteLinkModal" class="rte-modal-backdrop">
    <div class="glass-card" style="width: 100%; max-width: 420px;">
        <h4 style="margin-bottom: 0.85rem; font-weight: 800;">Insert Link</h4>
        <div style="margin-bottom: 0.75rem;">
            <label class="admin-label">URL (https:// or mailto:) *</label>
            <input type="text" id="rteLinkUrl" class="admin-control" placeholder="https://aasthavani.com or mailto:help@aasthavani.com" style="width: 100%;">
        </div>
        <div style="margin-bottom: 1rem;">
            <label class="admin-label">Link Text (optional if text is selected)</label>
            <input type="text" id="rteLinkText" class="admin-control" placeholder="e.g. help@aasthavani.com" style="width: 100%;">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
            <button type="button" id="rteLinkCancel" class="btn-outline-sm">Cancel</button>
            <button type="button" id="rteLinkApply" class="btn-gold">Insert Link</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const editor = document.getElementById('rteEditor');
    const preview = document.getElementById('rtePreview');
    const source = document.getElementById('rteSource');
    const toolbar = document.getElementById('rteToolbar');
    const headingSelect = document.getElementById('rteHeadingSelect');
    const stats = document.getElementById('rteStats');
    const form = document.getElementById('legalPageForm');
    const linkModal = document.getElementById('rteLinkModal');
    const linkUrlInput = document.getElementById('rteLinkUrl');
    const linkTextInput = document.getElementById('rteLinkText');

    let currentMode = 'visual';
    let savedRange = null;

    function updateStats() {
        const text = (currentMode === 'source' ? source.value.replace(/<[^>]*>/g, ' ') : editor.innerText || '').trim();
        const words = text ? text.split(/\s+/).length : 0;
        stats.textContent = words + ' words · ' + text.length + ' characters';
    }

    function syncSourceFromEditor() {
        source.value = editor.innerHTML.trim();
        updateStats();
    }

    function refreshToolbarStates() {
        if (currentMode !== 'visual') return;
        toolbar.querySelectorAll('.rte-btn[data-cmd]').forEach(function (btn) {
            try {
                btn.classList.toggle('is-active', document.queryCommandState(btn.dataset.cmd));
            } catch (e) {}
        });
        try {
            const block = (document.queryCommandValue('formatBlock') || 'p').toLowerCase().replace(/[<>]/g, '');
            if (['p', 'h1', 'h2', 'h3', 'blockquote'].includes(block)) {
                headingSelect.value = block;
            }
        } catch (e) {}
    }

    headingSelect.addEventListener('change', function () {
        if (currentMode !== 'visual') return;
        editor.focus();
        document.execCommand('formatBlock', false, '<' + headingSelect.value + '>');
        syncSourceFromEditor();
        refreshToolbarStates();
    });

    toolbar.querySelectorAll('.rte-btn[data-cmd]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (currentMode !== 'visual') return;
            editor.focus();
            document.execCommand(btn.dataset.cmd, false, null);
            syncSourceFromEditor();
            refreshToolbarStates();
        });
    });

    document.getElementById('rteInsertTable').addEventListener('click', function () {
        if (currentMode !== 'visual') return;
        editor.focus();
        const html = '<table><thead><tr><th>Column 1</th><th>Column 2</th><th>Column 3</th></tr></thead><tbody><tr><td>Value 1</td><td>Value 2</td><td>Value 3</td></tr></tbody></table><p><br></p>';
        document.execCommand('insertHTML', false, html);
        syncSourceFromEditor();
    });

    document.getElementById('rteOpenLinkModal').addEventListener('click', function () {
        if (currentMode !== 'visual') return;
        const sel = window.getSelection();
        savedRange = sel && sel.rangeCount > 0 ? sel.getRangeAt(0) : null;
        linkTextInput.value = sel ? sel.toString() : '';
        linkUrlInput.value = 'https://';
        linkModal.classList.add('is-open');
        linkUrlInput.focus();
    });

    document.getElementById('rteLinkCancel').addEventListener('click', function () {
        linkModal.classList.remove('is-open');
    });

    document.getElementById('rteLinkApply').addEventListener('click', function () {
        const url = linkUrlInput.value.trim();
        const label = linkTextInput.value.trim();
        linkModal.classList.remove('is-open');
        if (!url) return;

        editor.focus();
        if (savedRange) {
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(savedRange);
        }
        if (label && (!savedRange || savedRange.collapsed)) {
            const a = document.createElement('a');
            a.href = url;
            a.textContent = label;
            document.execCommand('insertHTML', false, a.outerHTML);
        } else {
            document.execCommand('createLink', false, url);
        }
        syncSourceFromEditor();
    });

    toolbar.querySelectorAll('.rte-mode-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetMode = btn.dataset.mode;
            if (targetMode === currentMode) return;

            if (currentMode === 'visual') {
                source.value = editor.innerHTML.trim();
            } else if (currentMode === 'source') {
                editor.innerHTML = source.value;
            }

            currentMode = targetMode;
            toolbar.querySelectorAll('.rte-mode-btn').forEach(b => b.classList.toggle('is-active', b === btn));

            editor.style.display = targetMode === 'visual' ? 'block' : 'none';
            preview.style.display = targetMode === 'preview' ? 'block' : 'none';
            source.style.display = targetMode === 'source' ? 'block' : 'none';

            if (targetMode === 'preview') {
                preview.innerHTML = source.value;
            }
            updateStats();
        });
    });

    editor.addEventListener('input', syncSourceFromEditor);
    editor.addEventListener('keyup', refreshToolbarStates);
    editor.addEventListener('mouseup', refreshToolbarStates);
    source.addEventListener('input', updateStats);

    form.addEventListener('submit', function () {
        if (currentMode === 'visual') {
            source.value = editor.innerHTML.trim();
        }
    });

    updateStats();
});
</script>
@endsection
