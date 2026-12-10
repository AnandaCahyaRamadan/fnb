@once
<script>
window.downloadLoyaltyCard = function ({ tenantName, customerName, customerNumber, phone, points, isMember }) {
    const canvas = document.createElement('canvas');
    canvas.width = 860;
    canvas.height = 540;
    const ctx = canvas.getContext('2d');

    // Background gradient
    const grad = ctx.createLinearGradient(0, 0, 860, 540);
    grad.addColorStop(0, '#1e3a8a');
    grad.addColorStop(0.6, '#1d4ed8');
    grad.addColorStop(1, '#0f172a');
    ctx.fillStyle = grad;
    ctx.beginPath();
    ctx.roundRect(0, 0, 860, 540, 32);
    ctx.fill();

    // Decorative circles
    ctx.fillStyle = 'rgba(255, 255, 255, 0.06)';
    ctx.beginPath();
    ctx.arc(760, 90, 180, 0, Math.PI * 2);
    ctx.fill();
    ctx.beginPath();
    ctx.arc(120, 480, 140, 0, Math.PI * 2);
    ctx.fill();

    // Brand / Tenant Name
    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 34px system-ui, -apple-system, sans-serif';
    ctx.fillText(tenantName || 'Raya POS', 52, 76);

    // Badge
    ctx.fillStyle = isMember ? '#fbbf24' : '#cbd5e1';
    ctx.beginPath();
    ctx.roundRect(52, 98, 220, 32, 16);
    ctx.fill();
    ctx.fillStyle = '#0f172a';
    ctx.font = 'bold 15px system-ui, -apple-system, sans-serif';
    ctx.fillText(isMember ? '★ LOYALTY MEMBER' : 'GUEST CUSTOMER', 72, 120);

    // Points Box (Top Right)
    ctx.fillStyle = 'rgba(255, 255, 255, 0.14)';
    ctx.beginPath();
    ctx.roundRect(590, 48, 218, 96, 20);
    ctx.fill();
    ctx.fillStyle = '#bfdbfe';
    ctx.font = '600 15px system-ui, -apple-system, sans-serif';
    ctx.fillText('SALDO POIN', 616, 80);
    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 38px system-ui, -apple-system, sans-serif';
    ctx.fillText((points ?? 0) + ' pts', 616, 124);

    // Customer Name
    ctx.fillStyle = '#93c5fd';
    ctx.font = '600 16px system-ui, -apple-system, sans-serif';
    ctx.fillText('NAMA PELANGGAN', 52, 260);
    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 40px system-ui, -apple-system, sans-serif';
    ctx.fillText(customerName || '-', 52, 308);

    // Phone & Member Number
    ctx.fillStyle = '#93c5fd';
    ctx.font = '600 15px system-ui, -apple-system, sans-serif';
    ctx.fillText('NO. MEMBER', 52, 410);
    ctx.fillText('NO. HP', 360, 410);

    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 24px monospace';
    ctx.fillText(customerNumber || '-', 52, 446);
    ctx.fillText(phone || '-', 360, 446);

    // Footer note
    ctx.fillStyle = 'rgba(255, 255, 255, 0.55)';
    ctx.font = '14px system-ui, -apple-system, sans-serif';
    ctx.fillText('Tunjukkan kartu ini saat bertransaksi untuk mengumpulkan & menukar poin.', 52, 502);

    const link = document.createElement('a');
    const safeName = (customerName || 'member').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    link.download = `kartu-loyalty-${safeName}.png`;
    link.href = canvas.toDataURL('image/png');
    link.click();
};
</script>
@endonce
