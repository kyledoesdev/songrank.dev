const COLORS = ['#a855f7', '#c084fc', '#1db954', '#fbbf24', '#f472b6', '#38bdf8'];
const LIFETIME = 3000;
const GRAVITY = 1100;
const DRAG = 1.6;

/**
 * One confetti pop from both bottom corners, drawn on a canvas that never takes a click
 * and removes itself when the last piece fades. Skipped for anyone who prefers reduced motion.
 */
export default function confetti() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const { innerWidth: width, innerHeight: height } = window;
    const scale = window.devicePixelRatio || 1;
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');

    canvas.width = width * scale;
    canvas.height = height * scale;
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9998';
    context.scale(scale, scale);
    document.body.appendChild(canvas);

    const perCorner = width < 640 ? 50 : 90;
    const pieces = [
        ...Array.from({ length: perCorner }, () => piece(0, 1, width, height)),
        ...Array.from({ length: perCorner }, () => piece(width, -1, width, height)),
    ];

    let startedAt = null;
    let previous = null;

    const draw = (now) => {
        startedAt ??= now;

        const elapsed = now - startedAt;
        const seconds = Math.min((now - (previous ?? now)) / 1000, 0.05);
        previous = now;

        if (elapsed >= LIFETIME || !canvas.isConnected) {
            canvas.remove();

            return;
        }

        context.clearRect(0, 0, width, height);
        context.globalAlpha = Math.min(1, (LIFETIME - elapsed) / 800);

        pieces.forEach((piece) => {
            piece.velocityX -= piece.velocityX * DRAG * seconds;
            piece.velocityY += (GRAVITY - piece.velocityY * DRAG) * seconds;
            piece.x += piece.velocityX * seconds;
            piece.y += piece.velocityY * seconds;
            piece.angle += piece.spin * seconds;

            context.save();
            context.translate(piece.x, piece.y);
            context.rotate(piece.angle);
            context.scale(1, Math.cos(piece.angle * 2));
            context.fillStyle = piece.color;
            context.fillRect(-piece.size / 2, -piece.size / 4, piece.size, piece.size / 2);
            context.restore();
        });

        requestAnimationFrame(draw);
    };

    requestAnimationFrame(draw);
}

function piece(x, direction, width, height) {
    const spread = Math.random();

    return {
        x,
        y: height,
        velocityX: direction * (0.1 + spread * 0.9) * Math.min(width, 1400),
        velocityY: -(0.9 + Math.random() * 1.1) * Math.min(height, 1100) * 1.3,
        angle: Math.random() * Math.PI * 2,
        spin: (Math.random() - 0.5) * 12,
        size: 8 + Math.random() * 6,
        color: COLORS[Math.floor(Math.random() * COLORS.length)],
    };
}
