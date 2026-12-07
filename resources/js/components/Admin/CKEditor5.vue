<script setup>
import { ref, onMounted, onUnmounted, watch, nextTick, shallowRef } from 'vue';

// Import CKEditor5 Core from npm packages
import {
    ClassicEditor,
    Essentials,
    Bold,
    Italic,
    Underline,
    Strikethrough,
    Subscript,
    Superscript,
    Code,
    Paragraph,
    Heading,
    Font,
    Alignment,
    Indent,
    IndentBlock,
    List,
    ListProperties,
    TodoList,
    Link,
    LinkImage,
    Image,
    ImageBlock,
    ImageInline,
    ImageCaption,
    ImageStyle,
    ImageToolbar,
    ImageResize,
    ImageInsert,
    ImageUpload,
    Base64UploadAdapter,
    Table,
    TableToolbar,
    TableProperties,
    TableCellProperties,
    TableColumnResize,
    TableCaption,
    MediaEmbed,
    BlockQuote,
    CodeBlock,
    HorizontalLine,
    PageBreak,
    FindAndReplace,
    SpecialCharacters,
    SpecialCharactersEssentials,
    SpecialCharactersArrows,
    SpecialCharactersCurrency,
    SpecialCharactersLatin,
    SpecialCharactersMathematical,
    SpecialCharactersText,
    Highlight,
    RemoveFormat,
    ShowBlocks,
    SourceEditing,
    GeneralHtmlSupport,
    FullPage,
    HtmlEmbed,
    HtmlComment,
    PasteFromOffice,
    TextTransformation,
    Mention,
    WordCount,
    Autosave,
    Autoformat,
    AutoImage,
    AutoLink,
    Fullscreen,
    CloudServices,
    Bookmark,
    TextPartLanguage,
    SelectAll,
    Clipboard,
    Enter,
    ShiftEnter,
    Typing,
    Undo
} from 'ckeditor5';

// Import ALL Premium Features
import {
    FormatPainter,
    CaseChange,
    ExportPdf,
    ExportWord,
    ImportWord,
    SlashCommand,
    MultiLevelList,
    TableOfContents,
    Template,
    MergeFields,
    PasteFromOfficeEnhanced,
    ExportInlineStyles,
    Footnotes
    // Note: DocumentOutline, Pagination, PasteFromGoogleDocs, RevisionHistory, AIAssistant
    // are not available in ckeditor5-premium-features v47.3.0 npm package
    // These features may require CKEditor Cloud Services or separate licensing
} from 'ckeditor5-premium-features';

// Import ImageEditorModal for Toast UI integration
import ImageEditorModal from './ImageEditorModal.vue';

// Import CSS
import 'ckeditor5/ckeditor5.css';
import 'ckeditor5-premium-features/ckeditor5-premium-features.css';

const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, default: 'editor' },
    placeholder: { type: String, default: 'Mulai menulis...' },
    height: { type: Number, default: 400 }
});

const emit = defineEmits(['update:modelValue']);

const editorRef = ref(null);
const editorInstance = shallowRef(null);
const isLoading = ref(true);
const errorMsg = ref('');
const wordCount = ref(0);

// Image Editor Modal State
const showImageEditor = ref(false);
const editingImageUrl = ref('');

// AI Toolbar State
const aiLoading = ref(false);
const panelOpen = ref(false);
const panelMode = ref('');
const panelTitle = ref('');
const panelSubtitle = ref('');
const generateTopic = ref('');
const generateType = ref('description');
const rewriteStyle = ref('formal');
const aiErrorMessage = ref('');
const seoResultsOpen = ref(false);
const seoResults = ref('');
const toastMessage = ref('');
const toastType = ref('success');

// CSRF Token
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content;

// Show Toast
const showToast = (msg, type = 'success') => {
    toastMessage.value = msg;
    toastType.value = type;
    setTimeout(() => toastMessage.value = '', 3000);
};

// Format AI Content
const formatAIContent = (content) => {
    return content
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.*?)\*/g, '<em>$1</em>')
        .replace(/^### (.*$)/gim, '<h3>$1</h3>')
        .replace(/^## (.*$)/gim, '<h2>$1</h2>')
        .replace(/^# (.*$)/gim, '<h1>$1</h1>')
        .replace(/\n\n/g, '</p><p>')
        .replace(/\n/g, '<br>');
};

// Open AI Panel
const openAIPanel = (mode) => {
    panelMode.value = mode;
    aiErrorMessage.value = '';
    if (mode === 'generate') {
        panelTitle.value = 'Studio Generasi AI';
        panelSubtitle.value = 'Buat konten berkualitas tinggi dengan AI';
    } else if (mode === 'rewrite') {
        panelTitle.value = 'Editor Tulis Ulang AI';
        panelSubtitle.value = 'Sempurnakan gaya bahasa';
    }
    panelOpen.value = true;
};

const closePanel = () => { panelOpen.value = false; aiErrorMessage.value = ''; };

// Execute AI based on mode
const executeAI = async () => {
    if (panelMode.value === 'generate') await generateContent();
    else if (panelMode.value === 'rewrite') await rewriteContent();
};

// Get selected text from editor
const getSelectedText = () => {
    if (!editorInstance.value) return '';
    const selection = editorInstance.value.model.document.selection;
    const range = selection.getFirstRange();
    let text = '';
    for (const item of range.getItems()) {
        if (item.is('$text') || item.is('$textProxy')) {
            text += item.data;
        }
    }
    return text;
};

// Generate Content
const generateContent = async () => {
    if (!generateTopic.value.trim()) { aiErrorMessage.value = 'Topik tidak boleh kosong!'; return; }
    aiLoading.value = true; aiErrorMessage.value = '';
    try {
        const res = await fetch('/admin/ai/generate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            body: JSON.stringify({ prompt: generateTopic.value, type: generateType.value })
        });
        const data = await res.json();
        if (data.success && data.content) {
            const currentContent = editorInstance.value.getData();
            editorInstance.value.setData(currentContent + formatAIContent(data.content));
            closePanel(); generateTopic.value = ''; showToast('Konten berhasil dibuat!');
        } else { aiErrorMessage.value = data.error || 'Generasi gagal.'; }
    } catch { aiErrorMessage.value = 'Terjadi kesalahan jaringan.'; }
    finally { aiLoading.value = false; }
};

// Rewrite Content
const rewriteContent = async () => {
    const selectedText = getSelectedText();
    if (!selectedText.trim()) { aiErrorMessage.value = 'Pilih teks yang ingin ditulis ulang.'; return; }
    aiLoading.value = true;
    try {
        const res = await fetch('/admin/ai/rewrite', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            body: JSON.stringify({ content: selectedText, style: rewriteStyle.value })
        });
        const data = await res.json();
        if (data.success && data.content) {
            const viewFragment = editorInstance.value.data.processor.toView(formatAIContent(data.content));
            const modelFragment = editorInstance.value.data.toModel(viewFragment);
            editorInstance.value.model.insertContent(modelFragment);
            closePanel(); showToast('Rewrite berhasil!');
        } else { aiErrorMessage.value = data.error || 'Rewrite gagal.'; }
    } catch { aiErrorMessage.value = 'Terjadi kesalahan jaringan.'; }
    finally { aiLoading.value = false; }
};

// Direct AI Actions
const executeDirectAction = async (action) => {
    const selectedText = getSelectedText();
    const allContent = editorInstance.value ? editorInstance.value.getData().replace(/<[^>]*>/g, '') : '';
    const content = selectedText.trim() ? selectedText : allContent;
    if (!content.trim()) { showToast('Tambahkan konten terlebih dahulu', 'error'); return; }
    aiLoading.value = true;
    try {
        const urls = { expand: '/admin/ai/expand', shorten: '/admin/ai/shorten', seo: '/admin/ai/seo-suggest' };
        const res = await fetch(urls[action], {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            body: JSON.stringify({ content })
        });
        const data = await res.json();
        if (data.success && data.content) {
            if (action === 'seo') { seoResults.value = formatAIContent(data.content); seoResultsOpen.value = true; }
            else {
                editorInstance.value.setData(formatAIContent(data.content));
                showToast('AI berhasil!');
            }
        } else { showToast(data.error || 'AI gagal', 'error'); }
    } catch { showToast('Terjadi kesalahan jaringan', 'error'); }
    finally { aiLoading.value = false; }
};

const LICENSE_KEY = 'eyJhbGciOiJFUzI1NiJ9.eyJleHAiOjE3NjkyMTI3OTksImp0aSI6ImY1MDg4ZDkxLWUzZjItNGQ5Mi1hNjhkLWUzZWZmODk3NzdiNCIsInVzYWdlRW5kcG9pbnQiOiJodHRwczovL3Byb3h5LWV2ZW50LmNrZWRpdG9yLmNvbSIsImRpc3RyaWJ1dGlvbkNoYW5uZWwiOlsiY2xvdWQiLCJkcnVwYWwiLCJzaCJdLCJ3aGl0ZUxhYmVsIjp0cnVlLCJsaWNlbnNlVHlwZSI6InRyaWFsIiwiZmVhdHVyZXMiOlsiKiJdLCJ2YyI6IjMzZmUyZGM0In0.IX5LRL_mcfM_PmODdPtmgCTBKWAUNgLqjObjpBRlm03C-fal4q2LSdlA9KLFYo97kL-M-8dFjyDD3NCtCER9dQ';

onMounted(async () => {
    await nextTick();
    
    try {
        isLoading.value = true;

        const editor = await ClassicEditor.create(editorRef.value, {
            licenseKey: LICENSE_KEY,
            plugins: [
                // Core Essential plugins
                Essentials, Clipboard, Enter, ShiftEnter, Typing, Undo, SelectAll,
                
                // Text formatting
                Bold, Italic, Underline, Strikethrough, Subscript, Superscript, Code,
                Paragraph, Heading, Font, Highlight, RemoveFormat,
                
                // Alignment & Indentation
                Alignment, Indent, IndentBlock,
                
                // Lists
                List, ListProperties, TodoList, MultiLevelList,
                
                // Links
                Link, LinkImage, AutoLink,
                
                // Images
                Image, ImageBlock, ImageInline, ImageCaption, ImageStyle, ImageToolbar, 
                ImageResize, ImageInsert, ImageUpload, AutoImage, Base64UploadAdapter,
                
                // Tables
                Table, TableToolbar, TableProperties, TableCellProperties, TableColumnResize, TableCaption,
                
                // Media & Embed
                MediaEmbed, BlockQuote, CodeBlock, HtmlEmbed,
                
                // Special content
                HorizontalLine, PageBreak, Bookmark, SpecialCharacters, 
                SpecialCharactersEssentials, SpecialCharactersArrows, SpecialCharactersCurrency,
                SpecialCharactersLatin, SpecialCharactersMathematical, SpecialCharactersText,
                
                // Find & Replace
                FindAndReplace,
                
                // Source & HTML
                ShowBlocks, SourceEditing, GeneralHtmlSupport, FullPage, HtmlComment,
                
                // Paste & Transform
                PasteFromOffice, TextTransformation, Autoformat,
                
                // Utilities
                Mention, WordCount, Autosave, Fullscreen, CloudServices, TextPartLanguage,
                
                // === PREMIUM PLUGINS ===
                FormatPainter,         // Format Painter
                CaseChange,            // Case Change
                ExportPdf,             // Export to PDF
                ExportWord,            // Export to Word
                ImportWord,            // Import from Word
                ExportInlineStyles,    // Export with Inline Styles
                SlashCommand,          // Slash Commands
                TableOfContents,       // Table of Contents
                Template,              // Templates
                MergeFields,           // Merge Fields
                PasteFromOfficeEnhanced, // Enhanced Paste from Office
                Footnotes              // Footnotes
            ],
            toolbar: {
                items: [
                    'undo', 'redo', '|',
                    'heading', '|',
                    'bold', 'italic', 'underline', 'strikethrough', 'subscript', 'superscript', 'code', '|',
                    'fontSize', 'fontFamily', 'fontColor', 'fontBackgroundColor', 'highlight', '|',
                    'alignment', '|',
                    'bulletedList', 'numberedList', 'multiLevelList', 'todoList', '|',
                    'outdent', 'indent', '|',
                    'link', 'insertImage', 'insertTable', 'mediaEmbed', '|',
                    'blockQuote', 'codeBlock', 'htmlEmbed', '|',
                    'horizontalLine', 'pageBreak', 'bookmark', '|',
                    '-',
                    'formatPainter', 'caseChange', 'removeFormat', '|',
                    'findAndReplace', 'specialCharacters', '|',
                    'tableOfContents', 'insertTemplate', 'footnote', '|',
                    'insertMergeField', 'previewMergeFields', '|',
                    'exportPdf', 'exportWord', 'importWord', '|',
                    'showBlocks', 'sourceEditing', 'fullscreen'
                ],
                shouldNotGroupWhenFull: false
            },
            menuBar: {
                isVisible: true
            },
            heading: {
                options: [
                    { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                    { model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_heading1' },
                    { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
                    { model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
                    { model: 'heading5', view: 'h5', title: 'Heading 5', class: 'ck-heading_heading5' },
                    { model: 'heading6', view: 'h6', title: 'Heading 6', class: 'ck-heading_heading6' }
                ]
            },
            fontSize: {
                options: [10, 12, 14, 'default', 18, 20, 22, 24, 28, 36, 48, 72],
                supportAllValues: true
            },
            fontFamily: {
                supportAllValues: true
            },
            image: {
                toolbar: [
                    'toggleImageCaption', 'imageTextAlternative', '|',
                    'imageStyle:inline', 'imageStyle:wrapText', 'imageStyle:breakText', '|',
                    'resizeImage'
                ]
            },
            table: {
                contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties']
            },
            link: {
                addTargetToExternalLinks: true,
                defaultProtocol: 'https://',
                decorators: {
                    toggleDownloadable: {
                        mode: 'manual',
                        label: 'Downloadable',
                        attributes: { download: 'file' }
                    }
                }
            },
            list: {
                properties: { styles: true, startIndex: true, reversed: true }
            },
            mention: {
                feeds: [{ marker: '@', feed: [] }]
            },
            htmlSupport: {
                allow: [{ name: /^.*$/, styles: true, attributes: true, classes: true }]
            },
            exportPdf: {
                stylesheets: [
                    'https://cdn.ckeditor.com/ckeditor5/47.2.0/ckeditor5.css',
                    'https://cdn.ckeditor.com/ckeditor5-premium-features/47.2.0/ckeditor5-premium-features.css'
                ],
                fileName: 'document.pdf',
                converterOptions: {
                    format: 'A4',
                    margin_top: '20mm',
                    margin_bottom: '20mm',
                    margin_right: '12mm',
                    margin_left: '12mm',
                    page_orientation: 'portrait'
                }
            },
            exportWord: {
                stylesheets: [
                    'https://cdn.ckeditor.com/ckeditor5/47.2.0/ckeditor5.css',
                    'https://cdn.ckeditor.com/ckeditor5-premium-features/47.2.0/ckeditor5-premium-features.css'
                ],
                fileName: 'document.docx',
                converterOptions: {
                    document: {
                        orientation: 'portrait',
                        size: 'A4',
                        margins: { top: '20mm', bottom: '20mm', right: '12mm', left: '12mm' }
                    }
                }
            },
            template: {
                definitions: [
                    {
                        title: 'Deskripsi Destinasi',
                        description: 'Template untuk deskripsi destinasi wisata',
                        data: '<h2>Nama Destinasi</h2><p>Deskripsi singkat...</p><h3>Fasilitas</h3><ul><li>Fasilitas 1</li></ul>'
                    },
                    {
                        title: 'Artikel Berita',
                        description: 'Template untuk artikel berita',
                        data: '<h2>Judul Berita</h2><p><strong>Tanggal:</strong> </p><p>Isi berita...</p>'
                    }
                ]
            },
            placeholder: props.placeholder,
            initialData: props.modelValue || ''
        });

        editorInstance.value = editor;

        // Word count
        const wordCountPlugin = editor.plugins.get('WordCount');
        if (wordCountPlugin) {
            wordCount.value = wordCountPlugin.words;
        }

        // Listen for changes
        editor.model.document.on('change:data', () => {
            const data = editor.getData();
            emit('update:modelValue', data);
            if (wordCountPlugin) {
                wordCount.value = wordCountPlugin.words;
            }
        });

        // Add double-click handler for image editing with Toast UI
        editor.editing.view.document.on('dblclick', (evt, data) => {
            const element = data.target;
            // Check if clicked element is an image
            if (element.is('element', 'img') || element.name === 'img') {
                const src = element.getAttribute('src');
                if (src) {
                    editingImageUrl.value = src;
                    showImageEditor.value = true;
                    evt.stop();
                }
            }
        });

        isLoading.value = false;

    } catch (error) {
        console.error('CKEditor5 error:', error);
        errorMsg.value = error.message;
        isLoading.value = false;
    }
});

onUnmounted(() => {
    if (editorInstance.value) {
        editorInstance.value.destroy().catch(e => console.error(e));
    }
});

watch(() => props.modelValue, (newVal) => {
    if (editorInstance.value && editorInstance.value.getData() !== newVal) {
        editorInstance.value.setData(newVal || '');
    }
});

// Handle image save from Toast UI Image Editor
const handleImageSave = (dataUrl) => {
    if (!editorInstance.value || !editingImageUrl.value) return;
    
    // Get current HTML and replace the old image with new one
    const currentData = editorInstance.value.getData();
    const updatedData = currentData.replace(editingImageUrl.value, dataUrl);
    editorInstance.value.setData(updatedData);
    
    // Reset state
    showImageEditor.value = false;
    editingImageUrl.value = '';
    showToast('Gambar berhasil diedit!', 'success');
};

const handleImageEditorClose = () => {
    showImageEditor.value = false;
    editingImageUrl.value = '';
};
</script>

<template>
    <div class="ckeditor-ai-wrapper">
        <!-- AI Toolbar Header -->
        <div class="ai-toolbar">
            <div class="ai-toolbar-inner">
                <div class="ai-toolbar-buttons">
                    <button type="button" @click="openAIPanel('generate')" class="ai-btn ai-btn-generate" :disabled="aiLoading">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                        <span>Generate</span>
                    </button>
                    <button type="button" @click="openAIPanel('rewrite')" class="ai-btn ai-btn-rewrite" :disabled="aiLoading">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                        <span>Rewrite</span>
                    </button>
                    <button type="button" @click="executeDirectAction('expand')" class="ai-btn ai-btn-expand" :disabled="aiLoading">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                        <span>Expand</span>
                    </button>
                    <button type="button" @click="executeDirectAction('shorten')" class="ai-btn ai-btn-shorten" :disabled="aiLoading">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Shorten</span>
                    </button>
                    <button type="button" @click="executeDirectAction('seo')" class="ai-btn ai-btn-seo" :disabled="aiLoading">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <span>SEO</span>
                    </button>
                </div>
                <div v-if="aiLoading" class="ai-loading">
                    <div class="ai-loading-spinner"></div>
                    <span>AI Thinking...</span>
                </div>
            </div>
        </div>

        <!-- Main Editor Container -->
        <div class="ckeditor-wrapper">
            <!-- Loading -->
            <div v-if="isLoading" class="loading-state">
                <div class="spinner"></div>
                <span>Loading CKEditor 5 Premium...</span>
            </div>
            
            <!-- Error -->
            <div v-if="errorMsg" class="error-state">
                <strong>Error:</strong> {{ errorMsg }}
            </div>
            
            <!-- Editor -->
            <div v-show="!isLoading && !errorMsg">
                <div ref="editorRef" :style="{ minHeight: height + 'px' }"></div>
                <div class="word-count-bar">
                    <span class="badge">CKEditor 5 Premium</span>
                    <span class="count">{{ wordCount }} words</span>
                </div>
            </div>
        </div>

        <!-- AI Panel Modal -->
        <div v-if="panelOpen" class="ai-modal-overlay" @click.self="closePanel">
            <div class="ai-modal">
                <div class="ai-modal-header">
                    <div>
                        <h3>{{ panelTitle }}</h3>
                        <p>{{ panelSubtitle }}</p>
                    </div>
                    <button @click="closePanel" class="ai-modal-close">&times;</button>
                </div>
                <div class="ai-modal-body">
                    <!-- Generate Mode -->
                    <div v-if="panelMode === 'generate'" class="ai-form">
                        <input v-model="generateTopic" type="text" placeholder="Masukkan topik..." class="ai-input">
                        <div class="ai-type-buttons">
                            <button type="button" @click="generateType = 'description'" :class="['ai-type-btn', generateType === 'description' && 'active']">Deskripsi</button>
                            <button type="button" @click="generateType = 'news'" :class="['ai-type-btn', generateType === 'news' && 'active']">Berita</button>
                            <button type="button" @click="generateType = 'article'" :class="['ai-type-btn', generateType === 'article' && 'active']">Artikel</button>
                        </div>
                    </div>
                    <!-- Rewrite Mode -->
                    <div v-if="panelMode === 'rewrite'" class="ai-form">
                        <p class="ai-hint">Pilih teks di editor, lalu pilih gaya:</p>
                        <div class="ai-type-buttons">
                            <button type="button" @click="rewriteStyle = 'formal'" :class="['ai-type-btn', rewriteStyle === 'formal' && 'active']">Formal</button>
                            <button type="button" @click="rewriteStyle = 'casual'" :class="['ai-type-btn', rewriteStyle === 'casual' && 'active']">Casual</button>
                            <button type="button" @click="rewriteStyle = 'seo'" :class="['ai-type-btn', rewriteStyle === 'seo' && 'active']">SEO</button>
                        </div>
                    </div>
                    <div v-if="aiErrorMessage" class="ai-error">{{ aiErrorMessage }}</div>
                </div>
                <div class="ai-modal-footer">
                    <button type="button" @click="executeAI" :disabled="aiLoading" class="ai-submit-btn">
                        {{ aiLoading ? 'Memproses...' : 'Mulai' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- SEO Results Modal -->
        <div v-if="seoResultsOpen" class="ai-modal-overlay" @click.self="seoResultsOpen = false">
            <div class="ai-modal ai-modal-wide">
                <div class="ai-modal-header">
                    <h3>Hasil Analisis SEO</h3>
                    <button @click="seoResultsOpen = false" class="ai-modal-close">&times;</button>
                </div>
                <div class="ai-modal-body">
                    <div class="seo-results" v-html="seoResults"></div>
                </div>
            </div>
        </div>

        <!-- Toast -->
        <div v-if="toastMessage" :class="['ai-toast', toastType === 'success' ? 'ai-toast-success' : 'ai-toast-error']">
            {{ toastMessage }}
        </div>

        <!-- Document Outline Sidebar Container -->
        <div ref="documentOutlineRef" class="document-outline-container"></div>

        <!-- Toast UI Image Editor Modal -->
        <ImageEditorModal
            :show="showImageEditor"
            :imageUrl="editingImageUrl"
            @close="handleImageEditorClose"
            @save="handleImageSave"
        />
    </div>
</template>

<style scoped>
.ckeditor-ai-wrapper {
    width: 100%;
}

/* Document Outline Container */
.document-outline-container {
    display: none; /* Hidden by default, CKEditor will manage visibility */
}

/* AI Toolbar - Separate Header */
.ai-toolbar {
    background: linear-gradient(135deg, #1e1b4b 0%, #4c1d95 50%, #1e1b4b 100%);
    padding: 12px 16px;
    border-radius: 12px 12px 0 0;
    margin-bottom: 0;
}
.ai-toolbar-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.ai-toolbar-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.ai-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: white;
    border: 1px solid rgba(255,255,255,0.2);
    cursor: pointer;
    transition: all 0.2s;
}
.ai-btn:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}
.ai-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.ai-btn-generate { background: linear-gradient(135deg, #10b981 0%, #06b6d4 100%); }
.ai-btn-rewrite { background: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%); }
.ai-btn-expand { background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%); }
.ai-btn-shorten { background: linear-gradient(135deg, #ec4899 0%, #f43f5e 100%); }
.ai-btn-seo { background: linear-gradient(135deg, #8b5cf6 0%, #a855f7 100%); }

.ai-loading {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    background: rgba(255,255,255,0.1);
    border-radius: 20px;
    color: #a5f3fc;
    font-size: 12px;
    font-weight: 600;
}
.ai-loading-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top-color: #a5f3fc;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

/* Editor Wrapper - Full Width */
.ckeditor-wrapper {
    border: 1px solid #e2e8f0;
    border-top: none;
    border-radius: 0 0 12px 12px;
    overflow: hidden;
    background: white;
    width: 100%;
}
.loading-state {
    padding: 40px;
    text-align: center;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}
.spinner {
    width: 24px;
    height: 24px;
    border: 3px solid #e2e8f0;
    border-top-color: #8b5cf6;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}
@keyframes spin {
    to { transform: rotate(360deg); }
}
.error-state {
    padding: 20px;
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}
.word-count-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border-top: 1px solid #e2e8f0;
}
.badge {
    font-size: 11px;
    font-weight: 600;
    color: #7c3aed;
    background: #ede9fe;
    padding: 4px 10px;
    border-radius: 12px;
}
.count {
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
}

/* AI Modal */
.ai-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(0,0,0,0.5);
    backdrop-filter: blur(4px);
}
.ai-modal {
    background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #1e1b4b 100%);
    border-radius: 16px;
    padding: 24px;
    width: 90%;
    max-width: 450px;
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
    border: 1px solid rgba(255,255,255,0.1);
}
.ai-modal-wide {
    max-width: 700px;
    max-height: 80vh;
    overflow-y: auto;
}
.ai-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 20px;
}
.ai-modal-header h3 {
    font-size: 18px;
    font-weight: 700;
    color: white;
    margin: 0;
}
.ai-modal-header p {
    font-size: 13px;
    color: rgba(255,255,255,0.6);
    margin: 4px 0 0;
}
.ai-modal-close {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(255,255,255,0.1);
    border: none;
    color: white;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ai-modal-close:hover {
    background: rgba(255,255,255,0.2);
}
.ai-modal-body {
    margin-bottom: 20px;
}
.ai-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.ai-input {
    width: 100%;
    padding: 12px 16px;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(255,255,255,0.1);
    color: white;
    font-size: 14px;
}
.ai-input::placeholder {
    color: rgba(255,255,255,0.4);
}
.ai-input:focus {
    outline: none;
    border-color: #8b5cf6;
}
.ai-type-buttons {
    display: flex;
    gap: 8px;
}
.ai-type-btn {
    flex: 1;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(255,255,255,0.05);
    color: white;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
}
.ai-type-btn:hover {
    background: rgba(255,255,255,0.1);
}
.ai-type-btn.active {
    background: #8b5cf6;
    border-color: #8b5cf6;
}
.ai-hint {
    color: rgba(255,255,255,0.6);
    font-size: 13px;
    margin: 0;
}
.ai-error {
    padding: 12px;
    border-radius: 8px;
    background: rgba(239,68,68,0.2);
    border: 1px solid rgba(239,68,68,0.3);
    color: #fca5a5;
    font-size: 13px;
}
.ai-modal-footer {
    display: flex;
    justify-content: flex-end;
}
.ai-submit-btn {
    padding: 12px 24px;
    border-radius: 10px;
    border: none;
    background: linear-gradient(135deg, #8b5cf6 0%, #d946ef 100%);
    color: white;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}
.ai-submit-btn:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(139,92,246,0.4);
}
.ai-submit-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* SEO Results */
.seo-results {
    background: rgba(255,255,255,0.05);
    padding: 16px;
    border-radius: 10px;
    color: white;
    font-size: 14px;
    line-height: 1.6;
}
.seo-results h1, .seo-results h2, .seo-results h3 {
    color: #a5f3fc;
    margin-top: 16px;
    margin-bottom: 8px;
}
.seo-results strong {
    color: #c4b5fd;
}

/* Toast */
.ai-toast {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 10000;
    padding: 12px 20px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 500;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    animation: slideIn 0.3s ease;
}
.ai-toast-success {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
}
.ai-toast-error {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
}
@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
</style>

<style>
.ck-editor__editable {
    min-height: 400px !important;
}
/* Toolbar horizontal scroll - single row with swipe */
.ck.ck-editor__top .ck-sticky-panel .ck-toolbar {
    flex-wrap: nowrap !important;
    overflow-x: auto !important;
    overflow-y: hidden !important;
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 transparent;
}
.ck.ck-editor__top .ck-sticky-panel .ck-toolbar::-webkit-scrollbar {
    height: 6px;
}
.ck.ck-editor__top .ck-sticky-panel .ck-toolbar::-webkit-scrollbar-track {
    background: transparent;
}
.ck.ck-editor__top .ck-sticky-panel .ck-toolbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}
.ck.ck-editor__top .ck-sticky-panel .ck-toolbar::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.ck.ck-toolbar__items {
    flex-wrap: nowrap !important;
}

/* FORCE NO HORIZONTAL SCROLL IN EDITOR CONTENT */
:deep(.ck-editor__main) {
    max-width: 100% !important;
    overflow-x: hidden !important;
}

:deep(.ck-content) {
    max-width: 100% !important;
    overflow-x: hidden !important;
    word-wrap: break-word !important;
    overflow-wrap: break-word !important;
    word-break: break-word !important;
    white-space: pre-wrap !important;
}

:deep(.ck-content p),
:deep(.ck-content li),
:deep(.ck-content td),
:deep(.ck-content div) {
    word-wrap: break-word !important;
    overflow-wrap: break-word !important;
    word-break: break-word !important;
    max-width: 100% !important;
}

.ckeditor-ai-wrapper {
    max-width: 100% !important;
    overflow-x: hidden !important;
}

.ckeditor-wrapper {
    max-width: 100% !important;
    overflow-x: hidden !important;
}

/* ========================================
   MINIMAL CONTENT STYLING - FONT & SPACING ONLY
   (No colors, no borders - just basic readability)
   ======================================== */

:deep(.ck-content) {
    font-family: 'Inter', 'Segoe UI', system-ui, sans-serif !important;
    font-size: 1rem !important;
    line-height: 1.75 !important;
    padding: 1rem !important;
}

:deep(.ck-content h1) {
    font-size: 1.75rem !important;
    font-weight: 700 !important;
    margin-top: 1.5rem !important;
    margin-bottom: 0.75rem !important;
    line-height: 1.3 !important;
}

:deep(.ck-content h2) {
    font-size: 1.5rem !important;
    font-weight: 700 !important;
    margin-top: 1.25rem !important;
    margin-bottom: 0.5rem !important;
    line-height: 1.35 !important;
}

:deep(.ck-content h3) {
    font-size: 1.25rem !important;
    font-weight: 600 !important;
    margin-top: 1rem !important;
    margin-bottom: 0.5rem !important;
}

:deep(.ck-content p) {
    font-size: 1rem !important;
    line-height: 1.75 !important;
    margin-bottom: 1rem !important;
}

:deep(.ck-content ul),
:deep(.ck-content ol) {
    padding-left: 1.5rem !important;
    margin-bottom: 1rem !important;
}

:deep(.ck-content li) {
    line-height: 1.75 !important;
    margin-bottom: 0.5rem !important;
}
</style>
