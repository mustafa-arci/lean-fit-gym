const memberQr = document.querySelector('[data-qr]');
if (memberQr && window.qrcode) {
    const qr = window.qrcode(0, 'M');
    qr.addData(memberQr.dataset.qr);
    qr.make();
    const modules = qr.getModuleCount();
    const scale = 8;
    memberQr.width = memberQr.height = (modules + 8) * scale;
    const ctx = memberQr.getContext('2d');
    ctx.fillStyle = 'white';
    ctx.fillRect(0, 0, memberQr.width, memberQr.height);
    ctx.fillStyle = 'black';
    for (let row = 0; row < modules; row++) {
        for (let column = 0; column < modules; column++) {
            if (qr.isDark(row, column)) ctx.fillRect((column + 4) * scale, (row + 4) * scale, scale, scale);
        }
    }
    const downloadQr = document.querySelector('[data-download]');
    downloadQr.href = memberQr.toDataURL('image/png');
    downloadQr.hidden = false;
}
