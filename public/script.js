document.addEventListener('DOMContentLoaded', () => {
    const viewReportBtn = document.getElementById('viewReportBtn');
    const exportPdfBtn = document.getElementById('exportPdfBtn');
    const reportPreview = document.getElementById('reportPreview');
    const previewContent = document.getElementById('previewContent');

    let lastBlobUrl = null;
    let logoDataUrl = null;
    let logoAspect = 1; // width / height

    const tanggalPembuatanInput = document.getElementById('tanggalPembuatan');
    if (tanggalPembuatanInput && !tanggalPembuatanInput.value) {
        tanggalPembuatanInput.value = new Date().toISOString().slice(0, 10);
    }

    // ===== II. Pelaksanaan Tugas: daftar tanggal kegiatan (bisa lebih dari satu) =====
    const tanggalKegiatanListEl = document.getElementById('tanggalKegiatanList');
    const tanggalKegiatanTemplate = document.getElementById('tanggalKegiatanTemplate');
    const tambahTanggalBtn = document.getElementById('tambahTanggalBtn');
    let tanggalKegiatanData = []; // [{ value: 'YYYY-MM-DD' }]

    const addTanggalBlock = () => {
        const tglState = { value: '' };
        tanggalKegiatanData.push(tglState);

        const node = tanggalKegiatanTemplate.content.cloneNode(true);
        const wrapper = node.querySelector('div');
        const input = node.querySelector('.tanggal-kegiatan-input');
        const hapusBtn = node.querySelector('.btn-hapus-tanggal');

        input.addEventListener('change', () => { tglState.value = input.value; });
        hapusBtn.addEventListener('click', () => {
            const idx = tanggalKegiatanData.indexOf(tglState);
            if (idx !== -1) tanggalKegiatanData.splice(idx, 1);
            wrapper.remove();
        });

        tanggalKegiatanListEl.appendChild(node);
    };

    if (tambahTanggalBtn) {
        tambahTanggalBtn.addEventListener('click', addTanggalBlock);
    }
    addTanggalBlock(); // minimal 1 tanggal saat form dibuka

    // ===== Jam mulai / selesai =====
    const sdSelesaiCheckbox = document.getElementById('sdSelesai');
    const jamSelesaiInput = document.getElementById('jamSelesai');
    if (sdSelesaiCheckbox && jamSelesaiInput) {
        const syncJamSelesai = () => {
            if (sdSelesaiCheckbox.checked) {
                jamSelesaiInput.disabled = true;
                jamSelesaiInput.removeAttribute('required');
                jamSelesaiInput.value = '';
                jamSelesaiInput.style.opacity = '0.5';
            } else {
                jamSelesaiInput.disabled = false;
                jamSelesaiInput.setAttribute('required', 'required');
                jamSelesaiInput.style.opacity = '1';
            }
        };
        sdSelesaiCheckbox.addEventListener('change', syncJamSelesai);
        syncJamSelesai();
    }

    // ===== Helper format Hari/Tanggal/Pukul dari input terstruktur =====
    const BULAN_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    const formatTanggalSingle = (dateStr) => {
        const [y, m, dd] = dateStr.split('-').map(Number);
        return `${dd} ${BULAN_ID[m - 1]} ${y}`;
    };

    const formatTanggalList = (dateStrs) => {
        const valid = [...new Set(dateStrs.filter(Boolean))].sort();
        if (!valid.length) return '';
        if (valid.length === 1) return formatTanggalSingle(valid[0]);
        const parts = valid.map(s => { const [y, m, dd] = s.split('-').map(Number); return { y, m, dd, raw: s }; });
        const first = parts[0], last = parts[parts.length - 1];
        if (parts.length === 2 && first.y === last.y && first.m === last.m) {
            return `${first.dd} \u2013 ${last.dd} ${BULAN_ID[first.m - 1]} ${first.y}`;
        }
        return parts.map(p => formatTanggalSingle(p.raw)).join(', ');
    };

    const formatHariList = (hariArr) => {
        if (!hariArr.length) return '';
        if (hariArr.length === 1) return hariArr[0];
        if (hariArr.length === 2) return `${hariArr[0]} - ${hariArr[1]}`;
        return hariArr.join(', ');
    };

    const formatJam = (t) => (t || '').replace(':', '.');

    const getHariTanggalPukul = () => {
        const hariSelected = Array.from(document.querySelectorAll('.hari-opt:checked')).map(el => el.value);
        const tanggalSelected = tanggalKegiatanData.map(t => t.value).filter(Boolean);
        const hariTanggal = `${formatHariList(hariSelected)} / ${formatTanggalList(tanggalSelected)}`;

        const jamMulai = document.getElementById('jamMulai').value;
        const sdSelesai = document.getElementById('sdSelesai').checked;
        const jamSelesai = document.getElementById('jamSelesai').value;
        const pukul = jamMulai
            ? `${formatJam(jamMulai)} s.d. ${sdSelesai ? 'selesai' : formatJam(jamSelesai)}`
            : '';

        return {
            hariTanggal,
            pukul,
            hariCount: hariSelected.length,
            tanggalCount: tanggalSelected.length,
            jamMulaiFilled: !!jamMulai,
            jamSelesaiOk: sdSelesai || !!jamSelesai,
        };
    };

    // ===== Dokumentasi Kegiatan (upload foto per hari) =====
    const dokumentasiList = document.getElementById('dokumentasiList');
    const dokHariTemplate = document.getElementById('dokHariTemplate');
    const tambahHariBtn = document.getElementById('tambahHariBtn');
    let dokumentasiHari = []; // [{ label: '', photos: [{dataUrl, aspect}] }]

    const loadPhotoFile = (file) => new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                const maxW = 1000;
                const scale = Math.min(1, maxW / img.naturalWidth);
                const canvas = document.createElement('canvas');
                canvas.width = img.naturalWidth * scale;
                canvas.height = img.naturalHeight * scale;
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                resolve({ dataUrl: canvas.toDataURL('image/jpeg', 0.8), aspect: img.naturalWidth / img.naturalHeight });
            };
            img.onerror = () => resolve(null);
            img.src = e.target.result;
        };
        reader.onerror = () => resolve(null);
        reader.readAsDataURL(file);
    });

    const renderFotoThumb = (gridEl, hariState) => {
        gridEl.innerHTML = '';
        hariState.photos.forEach((foto, idx) => {
            const thumb = document.createElement('div');
            thumb.className = 'dok-foto-thumb';
            thumb.innerHTML = `<img src="${foto.dataUrl}" alt="Foto dokumentasi"><button type="button" class="dok-foto-hapus" title="Hapus foto">&times;</button>`;
            thumb.querySelector('.dok-foto-hapus').addEventListener('click', () => {
                hariState.photos.splice(idx, 1);
                renderFotoThumb(gridEl, hariState);
            });
            gridEl.appendChild(thumb);
        });
    };

    const addHariBlock = () => {
        const hariState = { label: '', photos: [] };
        dokumentasiHari.push(hariState);

        const node = dokHariTemplate.content.cloneNode(true);
        const wrapper = node.querySelector('.dok-hari');
        const labelInput = node.querySelector('.dok-label');
        const gridEl = node.querySelector('.dok-foto-grid');
        const fotoInput = node.querySelector('.dok-foto-input');
        const hapusHariBtn = node.querySelector('.btn-hapus-hari');

        labelInput.addEventListener('input', () => { hariState.label = labelInput.value; });

        fotoInput.addEventListener('change', async () => {
            const files = Array.from(fotoInput.files || []);
            for (const file of files) {
                const foto = await loadPhotoFile(file);
                if (foto) hariState.photos.push(foto);
            }
            renderFotoThumb(gridEl, hariState);
            fotoInput.value = '';
        });

        hapusHariBtn.addEventListener('click', () => {
            const idx = dokumentasiHari.indexOf(hariState);
            if (idx !== -1) dokumentasiHari.splice(idx, 1);
            wrapper.remove();
        });

        dokumentasiList.appendChild(node);
    };

    if (tambahHariBtn) {
        tambahHariBtn.addEventListener('click', addHariBlock);
    }

    // ===== Penandatangan Laporan (dinamis per-orang) =====
    const penandatanganListEl = document.getElementById('penandatanganList');
    const ttdTemplate = document.getElementById('ttdTemplate');
    const tambahTtdBtn = document.getElementById('tambahTtdBtn');
    let penandatanganData = []; // [{ nama: '', nip: '', jabatan: '' }]

    const addTtdBlock = () => {
        const ttdState = { nama: '', nip: '', jabatan: '' };
        penandatanganData.push(ttdState);

        const node = ttdTemplate.content.cloneNode(true);
        const wrapper = node.querySelector('.ttd-item');
        const namaInput = node.querySelector('.ttd-nama');
        const nipInput = node.querySelector('.ttd-nip');
        const jabatanInput = node.querySelector('.ttd-jabatan');
        const hapusBtn = node.querySelector('.btn-hapus-ttd');

        namaInput.addEventListener('input', () => { ttdState.nama = namaInput.value; });
        nipInput.addEventListener('input', () => { ttdState.nip = nipInput.value; });
        jabatanInput.addEventListener('input', () => { ttdState.jabatan = jabatanInput.value; });

        hapusBtn.addEventListener('click', () => {
            const idx = penandatanganData.indexOf(ttdState);
            if (idx !== -1) penandatanganData.splice(idx, 1);
            wrapper.remove();
        });

        penandatanganListEl.appendChild(node);
    };

    if (tambahTtdBtn) {
        tambahTtdBtn.addEventListener('click', addTtdBlock);
    }
    addTtdBlock(); // minimal 1 baris penandatangan saat form dibuka

    // ===== Koreksi Ketikan (AI) =====
    document.querySelectorAll('.btn-ai-fix').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const targetId = btn.getAttribute('data-target');
            const textarea = document.getElementById(targetId);
            if (!textarea || !textarea.value.trim()) {
                alert('Isi teks terlebih dahulu sebelum dikoreksi.');
                return;
            }
            const teksAsli = textarea.value;
            btn.disabled = true;
            const labelAsli = btn.textContent;
            btn.textContent = 'Memproses... (bisa sampai ~1 menit)';
            try {
                const res = await fetch('../api/koreksi_teks.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ teks: teksAsli }),
                });
                const result = await res.json().catch(() => ({ ok: false, error: 'Respon server tidak valid.' }));
                if (!res.ok || !result.ok) throw new Error(result.error || `HTTP ${res.status}`);
                textarea.value = result.hasil;
            } catch (err) {
                alert('Gagal mengoreksi teks: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.textContent = labelAsli;
            }
        });
    });

    const loadImageAsDataUrl = (src) => new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
            const canvas = document.createElement('canvas');
            canvas.width = img.naturalWidth;
            canvas.height = img.naturalHeight;
            canvas.getContext('2d').drawImage(img, 0, 0);
            try {
                resolve({ dataUrl: canvas.toDataURL('image/png'), aspect: img.naturalWidth / img.naturalHeight });
            } catch (e) {
                resolve({ dataUrl: null, aspect: 1 });
            }
        };
        img.onerror = () => resolve({ dataUrl: null, aspect: 1 });
        img.src = src;
    });

    loadImageAsDataUrl('logo.png').then(r => { logoDataUrl = r.dataUrl; logoAspect = r.aspect; });

    const getFormData = () => {
        const htp = getHariTanggalPukul();
        return {
            kepada: document.getElementById('kepada').value,
            perihalSurat: document.getElementById('perihalSurat').value,
            pendahuluan: document.getElementById('pendahuluan').value,
            hariTanggal: htp.hariTanggal,
            pukul: htp.pukul,
            hariCount: htp.hariCount,
            tanggalCount: htp.tanggalCount,
            jamMulaiFilled: htp.jamMulaiFilled,
            jamSelesaiOk: htp.jamSelesaiOk,
            tempatRapat: document.getElementById('tempatRapat').value,
            acara: document.getElementById('acara').value,
            pimpinanAcara: document.getElementById('pimpinanAcara').value,
            agendaPembahasan: document.getElementById('agendaPembahasan').value,
            pesertaRapat: document.getElementById('pesertaRapat').value,
            hasilPembahasan: document.getElementById('hasilPembahasan').value,
            kesimpulanSaranRTL: document.getElementById('kesimpulanSaranRTL').value,
            penutupText: document.getElementById('penutupText').value,
            tanggalPembuatan: document.getElementById('tanggalPembuatan').value,
            tampilkanHalaman: document.getElementById('opsiHalaman').checked,
            justifyText: document.getElementById('opsiJustify').checked,
            ttdSertakanNomor: document.getElementById('ttdSertakanNomor').checked,
            ttdSertakanJabatan: document.getElementById('ttdSertakanJabatan').checked,
        };
    };

    const isComplete = (d) => d.kepada && d.perihalSurat && d.pendahuluan &&
        d.hariCount > 0 && d.tanggalCount > 0 && d.jamMulaiFilled && d.jamSelesaiOk &&
        d.tempatRapat && d.acara && d.pimpinanAcara && d.agendaPembahasan && d.pesertaRapat &&
        d.hasilPembahasan && d.kesimpulanSaranRTL && d.penutupText && d.tanggalPembuatan &&
        penandatanganData.some(p => p.nama && p.nama.trim());

    // Menggabungkan baris lanjutan (yang tidak diawali "1." atau "a.") ke poin
    // sebelumnya, supaya kalimat yang kepotong baris saat diketik/di-paste tidak
    // dianggap poin baru dan diberi nomor sendiri.
    const mergeContinuationLines = (text) => {
        const rawLines = (text || '').split('\n').map(l => l.trim()).filter(l => l.length > 0);
        const merged = [];
        rawLines.forEach((line) => {
            const isNewItem = /^\d{1,2}\.\s+/.test(line) || /^[a-zA-Z]\.\s+/.test(line);
            if (isNewItem || merged.length === 0) {
                merged.push(line);
            } else {
                merged[merged.length - 1] += ' ' + line;
            }
        });
        return merged;
    };

    const buildPdf = (d, dokumentasi = [], penandatangan = []) => {
        const hasilItems = mergeContinuationLines(d.hasilPembahasan);
        const kesimpulanItems = mergeContinuationLines(d.kesimpulanSaranRTL);
        const penandatanganList = penandatangan.filter(p => p.nama && p.nama.trim());

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        doc.setFont('helvetica', 'normal');

        const margin = 15;
        const lineHeight = 6;
        const pageHeight = doc.internal.pageSize.height;
        const pageWidth = doc.internal.pageSize.width;
        const contentWidth = pageWidth - 2 * margin;
        let yPos = margin;
        let pageNumber = 1;

        const ensureSpace = (needed) => {
            if (yPos + needed > pageHeight - margin - 6) {
                const currentFont = doc.getFont().fontName;
                const currentFontStyle = doc.getFont().fontStyle;

                if (d.tampilkanHalaman) {
                    doc.setFont('helvetica', 'normal');
                    doc.setFontSize(9);
                    doc.text(`Halaman ${pageNumber}`, pageWidth - margin, pageHeight - margin, { align: 'right' });
                }

                doc.addPage();
                pageNumber++;
                yPos = margin;

                doc.setFont(currentFont, currentFontStyle);
                doc.setFontSize(11);
            }
        };

        // ===== Kop Surat =====
        const kopTop = yPos;
        const logoHeight = 24;
        const logoWidth = logoHeight * (logoAspect || 1);
        const logoX = margin + 2;
        const logoY = kopTop + 1;
        if (logoDataUrl) {
            try { doc.addImage(logoDataUrl, 'PNG', logoX, logoY, logoWidth, logoHeight); } catch (e) {}
        }

        const textLeft = logoX + logoWidth + 4;
        const textRight = pageWidth - margin;
        const kopCenterX = (textLeft + textRight) / 2;
        let kopY = kopTop + 5;

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(13);
        doc.text('PEMERINTAH KABUPATEN KEDIRI', kopCenterX, kopY, { align: 'center' });
        kopY += 6.5;

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(15);
        doc.text('DINAS KOMUNIKASI DAN INFORMATIKA', kopCenterX, kopY, { align: 'center' });
        kopY += 6;

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(10);
        doc.text('Jalan Sekartaji Nomor 2 Ds. Doko Kec. Ngasem 64182', kopCenterX, kopY, { align: 'center' });
        kopY += 4.5;
        doc.text('Telp. (0354) 682152. Pos-el diskominfo@kedirikab.go.id', kopCenterX, kopY, { align: 'center' });
        kopY += 4.5;
        doc.text('Laman www.diskominfo.kedirikab.go.id', kopCenterX, kopY, { align: 'center' });
        kopY += 6;

        const kopBottom = Math.max(kopY, logoY + logoHeight + 3);
        doc.setLineWidth(1.0);
        doc.line(margin, kopBottom, pageWidth - margin, kopBottom);
        doc.setLineWidth(0.3);
        doc.line(margin, kopBottom + 1.2, pageWidth - margin, kopBottom + 1.2);

        yPos = kopBottom + 14;

        // ===== Title =====
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(13);
        const title = 'LAPORAN PELAKSANAAN KEGIATAN';
        doc.text(title, pageWidth / 2, yPos, { align: 'center' });
        yPos += 10;

        // ===== Header: Kepada & Perihal =====
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(11);
        const headerLabelWidth = Math.max(doc.getTextWidth('Kepada'), doc.getTextWidth('Perihal')) + 1.5;
        const writeHeaderField = (label, value) => {
            const colonX = margin + headerLabelWidth;
            const valueX = colonX + 3;
            const valueLines = doc.splitTextToSize(String(value), contentWidth - (valueX - margin));
            ensureSpace(lineHeight * valueLines.length);
            doc.text(label, margin, yPos);
            doc.text(':', colonX, yPos);
            valueLines.forEach((line, idx) => { doc.text(line, valueX, yPos + idx * lineHeight); });
            yPos += lineHeight * valueLines.length;
        };
        writeHeaderField('Kepada', d.kepada);
        writeHeaderField('Perihal', d.perihalSurat);
        yPos += lineHeight;

        const toRoman = (num) => {
            const map = [['M', 1000], ['CM', 900], ['D', 500], ['CD', 400], ['C', 100], ['XC', 90], ['L', 50], ['XL', 40], ['X', 10], ['IX', 9], ['V', 5], ['IV', 4], ['I', 1]];
            let result = '';
            for (const [sym, val] of map) { while (num >= val) { result += sym; num -= val; } }
            return result;
        };

        const writeSectionHeading = (heading) => {
            ensureSpace(lineHeight * 2);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(11);
            doc.text(heading, margin, yPos);
            yPos += lineHeight;
            doc.setFont('helvetica', 'normal');
        };

        // jsPDF hanya menerapkan align:'justify' jika teks dikirim sebagai array,
        // jadi untuk pemanggilan per-baris (string biasa) kita hitung sendiri
        // spasi antar kata agar baris pas rata kanan-kiri.
        const drawJustifiedLine = (line, x, y, maxWidth) => {
            const words = line.split(' ').filter(w => w.length);
            if (words.length <= 1) { doc.text(line, x, y); return; }
            const totalTextWidth = words.reduce((sum, w) => sum + doc.getTextWidth(w), 0);
            const spaceWidth = (maxWidth - totalTextWidth) / (words.length - 1);
            let cx = x;
            words.forEach((w) => {
                doc.text(w, cx, y);
                cx += doc.getTextWidth(w) + spaceWidth;
            });
        };

        const writeParagraph = (text, justify) => {
            const lines = doc.splitTextToSize(text, contentWidth);
            ensureSpace(lineHeight * lines.length);
            lines.forEach((line, i) => {
                const isLastLine = i === lines.length - 1;
                if (justify && !isLastLine) {
                    drawJustifiedLine(line, margin, yPos + i * lineHeight, contentWidth);
                } else {
                    doc.text(line, margin, yPos + i * lineHeight);
                }
            });
            yPos += lineHeight * lines.length;
        };

        const labelWidth = 33;
        const writeField = (label, value) => {
            doc.setFont('helvetica', 'normal');
            const colonX = margin + labelWidth;
            const valueX = colonX + 3;
            const valueLines = doc.splitTextToSize(String(value), contentWidth - (valueX - margin));
            ensureSpace(lineHeight * valueLines.length);
            doc.text(label, margin, yPos);
            doc.text(':', colonX, yPos);
            valueLines.forEach((line, idx) => { doc.text(line, valueX, yPos + idx * lineHeight); });
            yPos += lineHeight * valueLines.length;
        };

        // Baris/poin yang sudah punya penomoran sendiri (mis. "1. Satu Data Indonesia"
        // atau "a. Implementasi ...") dipakai apa adanya supaya tidak tertulis dobel.
        // Baris tanpa penomoran akan diberi nomor urut otomatis.
        const writeStructuredList = (items, justify) => {
            const numberIndent = 0;
            const textIndent = 6;
            const subIndent = 6;
            const subTextIndent = 12;
            let autoCounter = 0;

            const writeWrapped = (lines, x, width) => {
                lines.forEach((line, i) => {
                    const isLastLine = i === lines.length - 1;
                    if (justify && !isLastLine) {
                        drawJustifiedLine(line, x, yPos + i * lineHeight, width);
                    } else {
                        doc.text(line, x, yPos + i * lineHeight);
                    }
                });
            };

            items.forEach((item) => {
                const numberMatch = item.match(/^(\d{1,2})\.\s*(.*)$/);
                const letterMatch = item.match(/^([a-zA-Z])\.\s*(.*)$/);

                if (numberMatch) {
                    const [, num, text] = numberMatch;
                    doc.setFont('helvetica', 'bold');
                    const lines = doc.splitTextToSize(text, contentWidth - textIndent);
                    ensureSpace(lineHeight * lines.length);
                    doc.text(`${num}.`, margin + numberIndent, yPos);
                    writeWrapped(lines, margin + textIndent, contentWidth - textIndent);
                    yPos += lineHeight * lines.length;
                    doc.setFont('helvetica', 'normal');
                } else if (letterMatch) {
                    const [, letter, text] = letterMatch;
                    const lines = doc.splitTextToSize(text, contentWidth - subTextIndent);
                    ensureSpace(lineHeight * lines.length);
                    doc.text(`${letter}.`, margin + subIndent, yPos);
                    writeWrapped(lines, margin + subTextIndent, contentWidth - subTextIndent);
                    yPos += lineHeight * lines.length;
                } else {
                    autoCounter++;
                    const lines = doc.splitTextToSize(item, contentWidth - textIndent);
                    ensureSpace(lineHeight * lines.length);
                    doc.text(`${autoCounter}.`, margin + numberIndent, yPos);
                    writeWrapped(lines, margin + textIndent, contentWidth - textIndent);
                    yPos += lineHeight * lines.length;
                }
            });
        };

        // ===== I. Pendahuluan =====
        writeSectionHeading(`${toRoman(1)}. Pendahuluan`);
        writeParagraph(d.pendahuluan, d.justifyText);
        yPos += lineHeight;

        // ===== II. Pelaksanaan Tugas =====
        writeSectionHeading(`${toRoman(2)}. Pelaksanaan Tugas`);
        writeField('Hari/Tanggal', d.hariTanggal);
        writeField('Pukul', d.pukul);
        writeField('Tempat', d.tempatRapat);
        writeField('Acara', d.acara);
        writeField('Pimpinan Acara', d.pimpinanAcara);
        yPos += lineHeight;
        writeParagraph(d.agendaPembahasan, d.justifyText);
        yPos += lineHeight;

        // ===== III. Peserta Rapat =====
        writeSectionHeading(`${toRoman(3)}. Peserta Rapat`);
        writeParagraph(d.pesertaRapat, d.justifyText);
        yPos += lineHeight;

        // ===== IV. Hasil yang Dicapai =====
        writeSectionHeading(`${toRoman(4)}. Hasil yang Dicapai`);
        writeStructuredList(hasilItems, d.justifyText);
        yPos += lineHeight;

        // ===== V. Kesimpulan / Saran / RTL =====
        writeSectionHeading(`${toRoman(5)}. Kesimpulan / Saran / RTL`);
        writeStructuredList(kesimpulanItems, d.justifyText);
        yPos += lineHeight;

        // ===== VI. Penutup =====
        ensureSpace(40);
        writeSectionHeading(`${toRoman(6)}. Penutup`);
        writeParagraph(d.penutupText, d.justifyText);
        yPos += lineHeight;

        // ===== Tanda tangan: seluruh blok (judul + tabel) di sisi kanan halaman =====
        const [tglYear, tglMonth, tglDay] = (d.tanggalPembuatan || '').split('-').map(Number);
        const tglDibuat = tglYear ? new Date(tglYear, tglMonth - 1, tglDay) : new Date();
        const tglFormatted = tglDibuat.toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });

        const ttdBlockX = pageWidth / 2 + 5; // blok tanda tangan mulai dari tengah ke kanan
        const ttdBlockWidth = pageWidth - margin - ttdBlockX;

        ensureSpace(lineHeight * 2);
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(11);
        doc.text(`Dibuat di: Kediri, ${tglFormatted}`, pageWidth - margin, yPos, { align: 'right' });
        yPos += lineHeight * 1.6;

        if (penandatanganList.length) {
            const noColWidth = d.ttdSertakanNomor ? 12 : 0;
            const detailColWidth = ttdBlockWidth - noColWidth;
            const cellPad = 2.5;

            // Baris header "Pembuatan laporan" — bagian dari kotak yang sama (menyatu, bukan mengambang)
            const headerRowHeight = lineHeight * 1.5;
            ensureSpace(headerRowHeight);
            doc.setDrawColor(0);
            doc.setLineWidth(0.2);
            doc.rect(ttdBlockX, yPos, ttdBlockWidth, headerRowHeight);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(10);
            doc.text('Pembuatan laporan', ttdBlockX + cellPad, yPos + headerRowHeight / 2 + 1.2);
            yPos += headerRowHeight;

            doc.setFontSize(10);
            penandatanganList.forEach((p, idx) => {
                const namaLines = doc.splitTextToSize(p.nama || '-', detailColWidth - cellPad * 2);
                const nipLines = p.nip ? doc.splitTextToSize(p.nip, detailColWidth - cellPad * 2) : [];
                const jabatanLines = (d.ttdSertakanJabatan && p.jabatan) ? doc.splitTextToSize(p.jabatan, detailColWidth - cellPad * 2) : [];
                const totalLines = namaLines.length + nipLines.length + jabatanLines.length;
                const rowHeight = Math.max(lineHeight * 1.6, totalLines * (lineHeight - 1) + cellPad * 2);

                ensureSpace(rowHeight);
                const rowTop = yPos;

                doc.setDrawColor(0);
                doc.setLineWidth(0.2);
                if (d.ttdSertakanNomor) {
                    doc.rect(ttdBlockX, rowTop, noColWidth, rowHeight);
                    doc.setFont('helvetica', 'normal');
                    doc.text(String(idx + 1), ttdBlockX + noColWidth / 2, rowTop + rowHeight / 2 + 1.2, { align: 'center' });
                }
                doc.rect(ttdBlockX + noColWidth, rowTop, detailColWidth, rowHeight);

                let cy = rowTop + cellPad + 3;
                const tx = ttdBlockX + noColWidth + cellPad;
                doc.setFont('helvetica', 'bold');
                namaLines.forEach((line) => { doc.text(line, tx, cy); cy += lineHeight - 1; });
                doc.setFont('helvetica', 'normal');
                nipLines.forEach((line) => { doc.text(line, tx, cy); cy += lineHeight - 1; });
                jabatanLines.forEach((line) => { doc.text(line, tx, cy); cy += lineHeight - 1; });

                yPos = rowTop + rowHeight;
            });
        }

        if (d.tampilkanHalaman) {
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(9);
            doc.text(`Halaman ${pageNumber}`, pageWidth - margin, pageHeight - margin, { align: 'right' });
        }

        // ===== Lampiran: Dokumentasi Kegiatan =====
        const hariDenganFoto = (dokumentasi || []).filter(h => h.photos && h.photos.length);
        if (hariDenganFoto.length) {
            const currentFont = doc.getFont().fontName;
            doc.addPage();
            pageNumber++;
            yPos = margin;

            doc.setFont('helvetica', 'bold');
            doc.setFontSize(13);
            doc.text('DOKUMENTASI KEGIATAN', pageWidth / 2, yPos, { align: 'center' });
            doc.setLineWidth(0.4);
            doc.line(pageWidth / 2 - 45, yPos + 2, pageWidth / 2 + 45, yPos + 2);
            yPos += 12;
            doc.setFontSize(12);

            const cols = 2;
            const gap = 6;
            const imgW = (contentWidth - gap * (cols - 1)) / cols;

            hariDenganFoto.forEach((hari) => {
                ensureSpace(lineHeight * 2);
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(11);
                doc.text(hari.label || 'Dokumentasi Kegiatan', margin, yPos);
                yPos += lineHeight + 2;
                doc.setFont('helvetica', 'normal');

                let colIdx = 0;
                let rowStartY = yPos;
                let rowMaxH = 0;

                hari.photos.forEach((foto) => {
                    const imgH = imgW / (foto.aspect || 4 / 3);
                    if (colIdx === 0) {
                        ensureSpace(imgH + 8);
                        rowStartY = yPos;
                    }
                    const x = margin + colIdx * (imgW + gap);
                    try { doc.addImage(foto.dataUrl, 'JPEG', x, rowStartY, imgW, imgH); } catch (e) {}
                    rowMaxH = Math.max(rowMaxH, imgH);
                    colIdx++;
                    if (colIdx === cols) {
                        yPos = rowStartY + rowMaxH + gap;
                        colIdx = 0;
                        rowMaxH = 0;
                    }
                });
                if (colIdx !== 0) yPos = rowStartY + rowMaxH + gap;
                yPos += 6;
            });

            doc.setFont(currentFont, 'normal');
            if (d.tampilkanHalaman) {
                doc.setFontSize(9);
                doc.text(`Halaman ${pageNumber}`, pageWidth - margin, pageHeight - margin, { align: 'right' });
            }
        }

        return doc;
    };

    const isMobileDevice = () => /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);
    const renderPdfToIframe = () => { previewContent.innerHTML = `<iframe src="${lastBlobUrl}#toolbar=1&navpanes=0&view=FitH" style="width:100%; height:80vh; border:none; background:#525659;" title="Pratinjau Laporan PDF"></iframe>`; };
    const renderFallbackLink = () => { previewContent.innerHTML = `<div style="padding:20px; text-align:center;"><p style="color:#ddd; margin-bottom:12px;">Pratinjau tidak tersedia di perangkat ini.</p><a href="${lastBlobUrl}" target="_blank" rel="noopener" style="display:inline-block; padding:10px 20px; background:#4a90e2; color:#fff; text-decoration:none; border-radius:5px;">Buka Laporan di Tab Baru</a></div>`; };
    const renderPdfToCanvas = async (arrayBuffer) => {
        const pdf = await window.pdfjsLib.getDocument({ data: arrayBuffer }).promise;
        const container = document.createElement('div');
        container.style.cssText = 'width:100%; max-height:80vh; overflow-y:auto; background:#525659; padding:10px; box-sizing:border-box;';
        const containerWidth = previewContent.clientWidth - 20;
        for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
            const page = await pdf.getPage(pageNum);
            const viewport = page.getViewport({ scale: 1 });
            const scale = containerWidth / viewport.width;
            const scaledViewport = page.getViewport({ scale: scale * (window.devicePixelRatio || 1) });
            const canvas = document.createElement('canvas');
            canvas.width = scaledViewport.width; canvas.height = scaledViewport.height;
            canvas.style.width = (scaledViewport.width / (window.devicePixelRatio || 1)) + 'px';
            canvas.style.height = (scaledViewport.height / (window.devicePixelRatio || 1)) + 'px';
            canvas.style.display = 'block'; canvas.style.margin = '0 auto 10px auto'; canvas.style.boxShadow = '0 2px 8px rgba(0,0,0,0.4)';
            await page.render({ canvasContext: canvas.getContext('2d'), viewport: scaledViewport }).promise;
            container.appendChild(canvas);
        }
        previewContent.innerHTML = ''; previewContent.appendChild(container);
    };

    viewReportBtn.addEventListener('click', async () => {
        const d = getFormData();
        if (!isComplete(d)) { alert('Mohon lengkapi semua kolom sebelum melihat pratinjau.'); return; }
        const doc = buildPdf(d, dokumentasiHari, penandatanganData);
        const blob = doc.output('blob');
        if (lastBlobUrl) URL.revokeObjectURL(lastBlobUrl);
        lastBlobUrl = URL.createObjectURL(blob);
        reportPreview.style.display = 'block'; exportPdfBtn.style.display = 'block';
        previewContent.innerHTML = '<p style="color:#ddd; text-align:center; padding:20px;">Memuat pratinjau...</p>';
        if (isMobileDevice()) { try { await renderPdfToCanvas(await blob.arrayBuffer()); } catch (err) { renderFallbackLink(); } }
        else { try { renderPdfToIframe(); } catch (err) { try { await renderPdfToCanvas(await blob.arrayBuffer()); } catch (err2) { renderFallbackLink(); } } }
    });

    const saveLaporanToServer = async (d, blob, filename) => {
        const formData = new FormData();
        Object.keys(d).forEach(k => formData.append(k, d[k]));
        formData.append('filename', filename);
        formData.append('pdf', blob, filename);
        const res = await fetch('../api/save_laporan.php', { method: 'POST', body: formData });
        const result = await res.json().catch(() => ({ ok: false, error: 'Respon server tidak valid.' }));
        if (!res.ok || !result.ok) throw new Error(result.error || `HTTP ${res.status}`);
        return result;
    };

    exportPdfBtn.addEventListener('click', async () => {
        const d = getFormData();
        if (!isComplete(d)) { alert('Mohon lengkapi semua kolom.'); return; }
        const doc = buildPdf(d, dokumentasiHari, penandatanganData);
        const filename = `Laporan_${d.perihalSurat.replace(/\s/g, '_')}_${new Date().getTime()}.pdf`;
        doc.save(filename);
        alert('Laporan berhasil diunduh.');
        // Simpan salinan ke database secara diam-diam (best-effort).
        // Gagal/berhasilnya TIDAK memengaruhi proses download di atas, dan tidak menampilkan alert ke user.
        try {
            const formExtra = { ...d, penandatangan: JSON.stringify(penandatanganData) };
            await saveLaporanToServer(formExtra, doc.output('blob'), filename);
        } catch (err) {
            console.warn('Gagal menyimpan salinan ke database (file tetap terunduh):', err);
        }
    });
});
