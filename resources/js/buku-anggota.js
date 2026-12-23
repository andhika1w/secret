import { PageFlip } from 'page-flip';

const PAGE_RATIO = 764 / 1024;

const BTI_LOGO_SVG = `
<svg viewBox="0 0 100 98" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <path d="M17 8H33C38.5228 8 43 12.4772 43 18V28C43 32.9706 47.0294 37 52 37H59C64.5228 37 69 41.4772 69 47V53C69 58.5228 64.5228 63 59 63H52C47.0294 63 43 67.0294 43 72V80C43 85.5228 38.5228 90 33 90H17C11.4772 90 7 85.5228 7 80V71C7 65.4772 11.4772 61 17 61H20C27.1797 61 33 55.6274 33 49C33 42.3726 27.1797 37 20 37H17C11.4772 37 7 32.5228 7 27V18C7 12.4772 11.4772 8 17 8Z" fill="#0D80F2" />
    <rect x="70" y="8" width="23" height="31" rx="7.5" fill="#F57718" />
    <rect x="57" y="77" width="36" height="13" rx="6.5" fill="#0D80F2" />
</svg>
`;

const GOLD_LINES_SVG = `
<svg class="bti-cover-lines" viewBox="0 0 764 1024" fill="none" preserveAspectRatio="none" aria-hidden="true">
    <line x1="255" y1="0" x2="0" y2="375" stroke="#C8B48A" stroke-opacity="0.4" stroke-width="1.5" />
    <line x1="165" y1="0" x2="764" y2="330" stroke="#C8B48A" stroke-opacity="0.35" stroke-width="1.5" />
    <line x1="540" y1="0" x2="764" y2="515" stroke="#C8B48A" stroke-opacity="0.38" stroke-width="1.5" />
    <line x1="0" y1="695" x2="215" y2="1024" stroke="#C8B48A" stroke-opacity="0.38" stroke-width="1.5" />
    <line x1="560" y1="1024" x2="764" y2="755" stroke="#C8B48A" stroke-opacity="0.4" stroke-width="1.5" />
    <line x1="455" y1="1024" x2="764" y2="850" stroke="#C8B48A" stroke-opacity="0.28" stroke-width="1.5" />
</svg>
`;

const PLACEHOLDER_PHOTO_SVG = `
<svg viewBox="0 0 64 64" fill="none" style="width:24cqw;height:24cqw;color:#706E6A;" aria-hidden="true">
    <rect x="6" y="12" width="52" height="40" rx="5" stroke="currentColor" stroke-width="4" />
    <circle cx="43" cy="24" r="4.5" fill="currentColor" />
    <path d="M12 44L25 29L35 40L43 32L52 44H12Z" fill="currentColor" />
</svg>
`;

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

const TEMA_VALID = new Set(['navy', 'royal', 'emerald', 'maroon', 'charcoal']);

function resolveTemaKelas(buku) {
    const t = String(buku?.tema_sampul || 'navy').toLowerCase();
    return `bti-theme-${TEMA_VALID.has(t) ? t : 'navy'}`;
}

function buildFrontCoverNode(buku) {
    const leaf = document.createElement('div');
    leaf.className = 'stf-page stf-page-cover';
    leaf.setAttribute('data-density', 'hard');
    const temaKelas = resolveTemaKelas(buku);

    if (buku.gambar_sampul) {
        leaf.innerHTML = `
            <div class="bti-page-surface bti-cover-front ${temaKelas}">
                <img src="${escapeHtml(buku.gambar_sampul)}" alt="Sampul ${escapeHtml(buku.label)}" class="bti-cover-custom-img">
                <div class="bti-cover-spine-left"></div>
                <div class="bti-cover-edge-highlight"></div>
            </div>
        `;
        return leaf;
    }

    leaf.innerHTML = `
        <div class="bti-page-surface bti-cover-front ${temaKelas}">
            <div class="bti-cover-dots-tr"></div>
            <div class="bti-cover-dots-bl"></div>
            ${GOLD_LINES_SVG}
            <div class="bti-cover-spine-left"></div>
            <div class="bti-cover-edge-highlight"></div>
            <div class="bti-cover-content">
                <div class="bti-cover-emblem">${BTI_LOGO_SVG}</div>
                <div class="bti-cover-org">Biro Teknik Informatika</div>
                <div class="bti-cover-year">${escapeHtml(buku.tahun)}</div>
                <div class="bti-cover-sub">${escapeHtml(buku.subjudul)}</div>
            </div>
        </div>
    `;
    return leaf;
}

function buildBackCoverNode(buku) {
    const leaf = document.createElement('div');
    leaf.className = 'stf-page stf-page-cover';
    leaf.setAttribute('data-density', 'hard');
    const temaKelas = resolveTemaKelas(buku);
    leaf.innerHTML = `
        <div class="bti-page-surface bti-cover-back ${temaKelas}">
            ${GOLD_LINES_SVG}
            <div class="bti-cover-spine-right"></div>
            <div class="bti-cover-edge-highlight"></div>
            <div class="bti-cover-back-content">
                <div class="bti-cover-back-logo">${BTI_LOGO_SVG}</div>
                <div class="bti-cover-back-rule"></div>
                <div class="bti-cover-back-title">Biro Teknik Informatika</div>
                <p class="bti-cover-back-desc">
                    ${escapeHtml(buku.deskripsi || 'Buku arsip resmi pengurus dan anggota aktif Biro Teknik Informatika. Kuatkan sinergi, gerakkan aksi nyata.')}
                </p>
                <div class="bti-cover-back-colophon">
                    EDISI ${escapeHtml(buku.tahun)} &bull; ${buku.halaman.length} HALAMAN ISI
                </div>
            </div>
        </div>
    `;
    return leaf;
}

function buildInnerPageNode(item, pageNumber, side) {
    const leaf = document.createElement('div');
    leaf.className = 'stf-page stf-page-inner';
    leaf.setAttribute('data-density', 'soft');

    const gutterClass = side === 'left' ? 'bti-gutter-right' : 'bti-gutter-left';
    const numPosClass = side === 'left' ? 'is-left' : 'is-right';

    if (item.tipe === 'divider') {
        leaf.innerHTML = `
            <div class="bti-page-surface bti-paper ${gutterClass}">
                <div class="bti-corner-logo">${BTI_LOGO_SVG}</div>
                <div class="bti-divider-layout">
                    <span class="bti-divider-kicker">${escapeHtml(item.kicker || 'BAGIAN / DIVISI')}</span>
                    <h4 class="bti-divider-title">${escapeHtml(item.judul)}</h4>
                    <span class="bti-divider-year">${escapeHtml(item.tahun)}</span>
                    <div class="bti-divider-rule"></div>
                    <div class="bti-divider-logo">${BTI_LOGO_SVG}</div>
                    ${item.deskripsi ? `<p class="bti-divider-desc">${escapeHtml(item.deskripsi)}</p>` : ''}
                    <div class="bti-divider-bottom-rule"></div>
                </div>
                <span class="bti-page-num ${numPosClass}">${pageNumber}</span>
            </div>
        `;
        return leaf;
    }

    const photoHtml = item.foto
        ? `<img src="${escapeHtml(item.foto)}" alt="Foto ${escapeHtml(item.nama)}" loading="lazy">`
        : PLACEHOLDER_PHOTO_SVG;

    const subInfo = item.angkatan
        ? `Angkatan ${item.angkatan}`
        : `Periode ${item.periode}`;

    leaf.innerHTML = `
        <div class="bti-page-surface bti-paper ${gutterClass}">
            <div class="bti-corner-logo">${BTI_LOGO_SVG}</div>

            <div class="bti-member-header">
                <span class="bti-divisi-text">${escapeHtml(item.divisi)}</span>
                <span class="bti-tahun-text">${escapeHtml(item.tahun)}</span>
            </div>

            <div class="bti-bar-thick bti-bar-top"></div>

            <div class="bti-member-photo-zone">
                <div class="bti-member-photo-frame">
                    ${photoHtml}
                </div>
            </div>

            <div class="bti-bar-thick bti-bar-mid"></div>

            <div class="bti-member-identity">
                <span class="bti-member-nama">${escapeHtml(item.nama)}</span>
                <span class="bti-member-jabatan">${escapeHtml(item.jabatan)}</span>
                <span class="bti-member-sub">${escapeHtml(subInfo)}</span>
            </div>

            <div class="bti-bar-thin bti-bar-moto-top"></div>

            <div class="bti-member-moto">
                <span class="bti-moto-label">Unit &amp; Peran</span>
                <p class="bti-moto-text">${escapeHtml(item.keterangan)}</p>
            </div>

            <div class="bti-bar-thin bti-bar-moto-bottom"></div>

            <span class="bti-page-num ${numPosClass}">${pageNumber}</span>
        </div>
    `;
    return leaf;
}

function buildEndpaperNode(buku) {
    const leaf = document.createElement('div');
    leaf.className = 'stf-page stf-page-inner';
    leaf.setAttribute('data-density', 'soft');
    leaf.innerHTML = `
        <div class="bti-page-surface bti-paper bti-gutter-left">
            <div class="bti-endpaper">
                <div class="bti-endpaper-logo">${BTI_LOGO_SVG}</div>
                <span class="bti-endpaper-title">Biro Teknik Informatika</span>
                <span class="bti-endpaper-year">Edisi ${escapeHtml(buku.tahun)}</span>
            </div>
        </div>
    `;
    return leaf;
}

export function registerBukuAnggota(Alpine) {
    Alpine.data('bukuAnggota', (daftarBuku = [], opsi = {}) => ({
        daftarBuku,
        inline: Boolean(opsi?.inline),
        maxPageHeight: Number(opsi?.maxPageHeight) > 0 ? Number(opsi.maxPageHeight) : 640,
        bukuAktifKunci: daftarBuku[0]?.kunci ?? '',
        modalTerbuka: false,
        currentPage: 0,
        totalLeaves: 2,
        isPortrait: false,
        zoom: 1,
        tocTerbuka: false,
        cariToc: '',
        isFullscreen: false,
        _pf: null,
        _resizeObserver: null,
        _resizeTimer: null,
        _lastStageW: 0,
        _lastStageH: 0,
        _onKeydown: null,
        _onFullscreenChange: null,

        get bukuAktif() {
            return this.daftarBuku.find((b) => b.kunci === this.bukuAktifKunci) ?? this.daftarBuku[0] ?? null;
        },

        get isFrontCoverClosed() {
            return !this.isPortrait && this.currentPage === 0;
        },

        get isBackCoverClosed() {
            return !this.isPortrait && this.totalLeaves > 1 && this.currentPage >= this.totalLeaves - 1;
        },

        get isBookOpen() {
            return this.currentPage > 0 && this.currentPage < this.totalLeaves - 1;
        },

        get temaSampulKelas() {
            return resolveTemaKelas(this.bukuAktif);
        },

        get viewportClasses() {
            return [
                this.temaSampulKelas,
                this.isFrontCoverClosed ? 'is-cover-front-closed' : '',
                this.isBackCoverClosed ? 'is-cover-back-closed' : '',
                this.isBookOpen ? 'is-book-open' : '',
            ].filter(Boolean).join(' ');
        },

        get labelHalaman() {
            const buku = this.bukuAktif;
            if (!buku) return '';
            const totalIsi = buku.halaman.length;
            if (this.currentPage === 0) return 'Sampul Depan';
            if (this.currentPage >= this.totalLeaves - 1) return 'Sampul Belakang';
            if (this.isPortrait) {
                const hal = Math.min(this.currentPage, totalIsi);
                return `Halaman ${hal} dari ${totalIsi}`;
            }
            const kiri = this.currentPage;
            const kanan = this.currentPage + 1;
            if (kiri > totalIsi) return 'Lembar Akhir';
            if (kanan > totalIsi) return `Halaman ${kiri} dari ${totalIsi}`;
            return `Halaman ${kiri}–${kanan} dari ${totalIsi}`;
        },

        get itemTocTersaring() {
            const buku = this.bukuAktif;
            if (!buku) return [];
            const q = this.cariToc.trim().toLowerCase();

            const items = [
                {
                    kode: 'S1',
                    judul: `Sampul Depan · ${buku.label}`,
                    subjudul: buku.subjudul,
                    leafIndex: 0,
                    pinned: true,
                },
            ];

            buku.halaman.forEach((hal, idx) => {
                const nomor = idx + 1;
                if (hal.tipe === 'divider') {
                    items.push({
                        kode: String(nomor),
                        judul: hal.judul,
                        subjudul: `${hal.kicker || 'Pembatas Bab'} · ${hal.tahun}`,
                        leafIndex: nomor,
                        pinned: false,
                    });
                } else {
                    items.push({
                        kode: String(nomor),
                        judul: hal.nama,
                        subjudul: `${hal.divisi} · ${hal.jabatan}`,
                        leafIndex: nomor,
                        pinned: false,
                    });
                }
            });

            items.push({
                kode: 'S2',
                judul: 'Sampul Belakang',
                subjudul: `Edisi ${buku.tahun}`,
                leafIndex: this.totalLeaves - 1,
                pinned: true,
            });

            if (!q) return items;
            return items.filter(
                (item) =>
                    item.pinned ||
                    item.judul.toLowerCase().includes(q) ||
                    item.subjudul.toLowerCase().includes(q),
            );
        },

        init() {
            if (!this.bukuAktif) return;

            if (this.inline) {
                this.$nextTick(() => {
                    requestAnimationFrame(() => {
                        this.bangunBuku(0);
                    });
                });
            }

            if (typeof ResizeObserver !== 'undefined' && this.$refs.stage) {
                this._resizeObserver = new ResizeObserver((entries) => {
                    if (!this.inline && !this.modalTerbuka) return;
                    const box = entries[0]?.contentRect;
                    if (box) {
                        const w = Math.round(box.width);
                        const h = Math.round(box.height);
                        if (Math.abs(w - this._lastStageW) < 4 && Math.abs(h - this._lastStageH) < 24) {
                            return;
                        }
                    }
                    clearTimeout(this._resizeTimer);
                    this._resizeTimer = setTimeout(() => {
                        if (this.inline || this.modalTerbuka) {
                            this.bangunBuku(this.currentPage);
                        }
                    }, 120);
                });
                this._resizeObserver.observe(this.$refs.stage);
            }

            this._onFullscreenChange = () => {
                this.isFullscreen = Boolean(this.$refs.shell && document.fullscreenElement === this.$refs.shell);
                if (this.inline || this.modalTerbuka) {
                    clearTimeout(this._resizeTimer);
                    this._resizeTimer = setTimeout(() => this.bangunBuku(this.currentPage), 80);
                }
            };
            document.addEventListener('fullscreenchange', this._onFullscreenChange);

            this._onKeydown = (e) => {
                const aktifModal = this.modalTerbuka;
                const fokusDiDalam = this.inline && (this.isFullscreen || this.$el.contains(document.activeElement));
                if (!aktifModal && !fokusDiDalam) return;

                if (e.key === 'Escape') {
                    if (this.tocTerbuka) {
                        e.preventDefault();
                        this.tocTerbuka = false;
                        return;
                    }
                    if (aktifModal) {
                        e.preventDefault();
                        this.tutupBuku();
                    }
                    return;
                }

                const target = e.target;
                if (
                    target &&
                    (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT')
                ) {
                    return;
                }

                if (e.key === 'ArrowRight' || e.key === 'PageDown') {
                    e.preventDefault();
                    this.halamanBerikutnya();
                } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
                    e.preventDefault();
                    this.halamanSebelumnya();
                } else if (e.key === 'Home') {
                    e.preventDefault();
                    this.lompatKe(0);
                } else if (e.key === 'End') {
                    e.preventDefault();
                    this.lompatKe(this.totalLeaves - 1);
                }
            };
            window.addEventListener('keydown', this._onKeydown);
        },

        destroy() {
            this.hancurkanPageFlip();
            document.body.classList.remove('overflow-hidden');
            if (this._resizeObserver) this._resizeObserver.disconnect();
            clearTimeout(this._resizeTimer);
            if (this._onKeydown) window.removeEventListener('keydown', this._onKeydown);
            if (this._onFullscreenChange) document.removeEventListener('fullscreenchange', this._onFullscreenChange);
        },

        bukaBuku(kunci, startIdx = 1) {
            this.bukuAktifKunci = kunci;
            this.zoom = 1;
            this.tocTerbuka = false;
            this.modalTerbuka = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => {
                requestAnimationFrame(() => {
                    this.bangunBuku(startIdx);
                });
            });
        },

        segarkanPratinjau() {
            this.$nextTick(() => {
                requestAnimationFrame(() => {
                    this.bangunBuku(this.currentPage || 0);
                });
            });
        },

        tutupBuku() {
            this.modalTerbuka = false;
            document.body.classList.remove('overflow-hidden');
            this.hancurkanPageFlip();
            if (this.$refs.bookHost) {
                this.$refs.bookHost.innerHTML = '';
            }
        },

        gantiBuku(kunci) {
            if (this.bukuAktifKunci === kunci) return;
            this.bukuAktifKunci = kunci;
            this.cariToc = '';
            this.tocTerbuka = false;
            this.zoom = 1;
            this.$nextTick(() => this.bangunBuku(0));
        },

        hancurkanPageFlip() {
            if (this._pf) {
                try {
                    this._pf.destroy();
                } catch (_) {
                    // abaikan bila DOM sudah terlepas
                }
                this._pf = null;
            }
        },

        bangunBuku(startIdx = 0) {
            const buku = this.bukuAktif;
            const stage = this.$refs.stage;
            const host = this.$refs.bookHost;
            if (!buku || !stage || !host) return;

            const rect = stage.getBoundingClientRect();
            const stageW = rect.width;
            const stageH = rect.height;
            if (stageW < 100 || stageH < 100) return;

            this._lastStageW = Math.round(stageW);
            this._lastStageH = Math.round(stageH);

            this.hancurkanPageFlip();
            host.innerHTML = '';

            const isNarrow = this.inline ? stageW < 450 : stageW < 740;
            this.isPortrait = isNarrow;

            const padX = isNarrow ? 14 : (this.inline ? 20 : 32);
            const padY = this.inline ? 20 : 24;
            const availW = Math.max(200, stageW - padX);
            const availH = Math.max(260, stageH - padY);

            const maxSingleW = isNarrow ? availW : availW / 2;
            const baseH = Math.min(availH, this.maxPageHeight);
            let baseW = Math.round(baseH * PAGE_RATIO);
            let finalH = Math.round(baseH);

            if (baseW > maxSingleW) {
                baseW = Math.max(150, Math.floor(maxSingleW));
                finalH = Math.round(baseW / PAGE_RATIO);
            }

            const pageW = Math.max(150, Math.round(baseW * this.zoom));
            const pageH = Math.max(201, Math.round(finalH * this.zoom));

            const bookRoot = document.createElement('div');
            bookRoot.style.width = `${isNarrow ? pageW : pageW * 2}px`;
            bookRoot.style.height = `${pageH}px`;
            host.appendChild(bookRoot);

            const leaves = [buildFrontCoverNode(buku)];
            if (buku.halaman.length === 0) {
                leaves.push(buildEndpaperNode(buku));
                leaves.push(buildEndpaperNode(buku));
            } else {
                buku.halaman.forEach((hal, idx) => {
                    const side = isNarrow ? 'right' : (idx % 2 === 0 ? 'left' : 'right');
                    leaves.push(buildInnerPageNode(hal, idx + 1, side));
                });

                if (buku.halaman.length % 2 === 1) {
                    leaves.push(buildEndpaperNode(buku));
                }
            }
            leaves.push(buildBackCoverNode(buku));

            this.totalLeaves = leaves.length;
            const clampedStart = Math.max(0, Math.min(startIdx, leaves.length - 1));
            this.currentPage = clampedStart;

            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const pf = new PageFlip(bookRoot, {
                width: pageW,
                height: pageH,
                size: 'fixed',
                minWidth: 170,
                maxWidth: 960,
                minHeight: 228,
                maxHeight: 1280,
                drawShadow: true,
                maxShadowOpacity: 0.5,
                flippingTime: reducedMotion ? 10 : 850,
                usePortrait: isNarrow,
                showCover: true,
                showPageCorners: true,
                useMouseEvents: true,
                clickEventForward: true,
                disableFlipByClick: false,
                swipeDistance: 28,
                mobileScrollSupport: true,
                autoSize: false,
                startZIndex: 1,
                startPage: clampedStart,
            });

            pf.loadFromHTML(leaves);
            pf.on('flip', (e) => {
                this.currentPage = typeof e.data === 'number' ? e.data : 0;
            });

            this._pf = pf;
        },

        halamanBerikutnya() {
            if (!this._pf || this.currentPage >= this.totalLeaves - 1) return;
            this._pf.flipNext('top');
        },

        halamanSebelumnya() {
            if (!this._pf || this.currentPage <= 0) return;
            this._pf.flipPrev('top');
        },

        lompatKe(idx) {
            if (!this._pf) return;
            const target = Math.max(0, Math.min(Number(idx), this.totalLeaves - 1));
            if (target === this.currentPage) return;
            if (Math.abs(target - this.currentPage) <= 2) {
                this._pf.flip(target, 'top');
            } else {
                this._pf.turnToPage(target);
                this.currentPage = target;
            }
        },

        aturZoom(delta) {
            const next = Math.round(Math.max(0.85, Math.min(1.3, this.zoom + delta)) * 100) / 100;
            if (next === this.zoom) return;
            this.zoom = next;
            this.$nextTick(() => this.bangunBuku(this.currentPage));
        },

        resetZoom() {
            if (this.zoom === 1) return;
            this.zoom = 1;
            this.$nextTick(() => this.bangunBuku(this.currentPage));
        },

        toggleFullscreen() {
            const shell = this.$refs.shell;
            if (!shell) return;
            if (document.fullscreenElement === shell) {
                document.exitFullscreen?.();
            } else {
                shell.requestFullscreen?.();
            }
        },

        itemTocAktif(leafIndex) {
            if (this.isPortrait || this.currentPage === 0 || this.currentPage >= this.totalLeaves - 1) {
                return leafIndex === this.currentPage;
            }
            return leafIndex === this.currentPage || leafIndex === this.currentPage + 1;
        },
    }));
}
