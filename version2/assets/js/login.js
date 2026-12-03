document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const orbs = document.querySelectorAll('.ambient-orb');
    const cursorGlow = document.getElementById('cursorGlow');
    const canvas = document.getElementById('bgCanvas');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

            const icon = this.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
            }
        });
    }

    const mouse = { x: -9999, y: -9999, active: false };
    const orbSpeeds = [18, -22, 28];

    document.addEventListener('mousemove', function(e) {
        mouse.x = e.clientX;
        mouse.y = e.clientY;
        mouse.active = true;

        if (cursorGlow) {
            cursorGlow.style.opacity = '1';
            cursorGlow.style.transform = `translate3d(${e.clientX - 180}px, ${e.clientY - 180}px, 0)`;
        }

        if (orbs.length > 0) {
            const normX = (e.clientX / window.innerWidth) - 0.5;
            const normY = (e.clientY / window.innerHeight) - 0.5;
            orbs.forEach((orb, idx) => {
                const factor = orbSpeeds[idx] || 16;
                orb.style.setProperty('--mx', `${(normX * factor).toFixed(1)}px`);
                orb.style.setProperty('--my', `${(normY * factor).toFixed(1)}px`);
            });
        }
    });

    document.addEventListener('mouseleave', function() {
        mouse.active = false;
        if (cursorGlow) {
            cursorGlow.style.opacity = '0';
        }
    });

    if (canvas) {
        const ctx = canvas.getContext('2d');
        let width = 0;
        let height = 0;
        let nodes = [];

        function initCanvas() {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            width = window.innerWidth;
            height = window.innerHeight;
            canvas.width = width * dpr;
            canvas.height = height * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            // Tăng số lượng chùm sáng nhiều hơn
            const count = Math.max(70, Math.min(135, Math.floor((width * height) / 11500)));
            nodes = Array.from({ length: count }, (_, idx) => ({
                x: Math.random() * width,
                y: Math.random() * height,
                vx: (Math.random() - 0.5) * 0.55,
                vy: (Math.random() - 0.5) * 0.55,
                radius: Math.random() * 2.1 + 1.2,
                baseAlpha: Math.random() * 0.35 + 0.22,
                orbitAngle: (idx * 2.39996) % (Math.PI * 2),
                orbitRadius: 24 + (idx % 7) * 14
            }));
        }

        function animate() {
            ctx.clearRect(0, 0, width, height);

            const linkDist = 135;
            const attractDist = 260;

            for (let i = 0; i < nodes.length; i++) {
                const p = nodes[i];
                let boost = 0;

                if (mouse.active) {
                    const dx = mouse.x - p.x;
                    const dy = mouse.y - p.y;
                    const dist = Math.hypot(dx, dy) || 1;

                    if (dist < attractDist) {
                        boost = 1 - dist / attractDist;
                        p.orbitAngle += 0.025 + boost * 0.035;

                        // Điểm đích bu quanh chuột theo vòng sáng nhẹ để không dính thành 1 điểm
                        const targetX = mouse.x + Math.cos(p.orbitAngle) * Math.min(p.orbitRadius, dist * 0.45);
                        const targetY = mouse.y + Math.sin(p.orbitAngle) * Math.min(p.orbitRadius, dist * 0.45);

                        const pull = 0.014 + boost * 0.032;
                        p.vx += (targetX - p.x) * pull * 0.08;
                        p.vy += (targetY - p.y) * pull * 0.08;

                        // Vẽ tia sáng nối tới chuột khi đến gần
                        if (dist < 185) {
                            ctx.beginPath();
                            ctx.moveTo(mouse.x, mouse.y);
                            ctx.lineTo(p.x, p.y);
                            ctx.strokeStyle = `rgba(216, 226, 255, ${(boost * 0.38).toFixed(3)})`;
                            ctx.lineWidth = 0.85 + boost * 0.65;
                            ctx.stroke();
                        }
                    }
                }

                p.x += p.vx;
                p.y += p.vy;

                // Giảm tốc nhẹ để chuyển động bu quanh chuột mượt và tự nhiên
                p.vx *= 0.965;
                p.vy *= 0.965;

                // Giữ vận tốc nền tối thiểu để các chùm sáng luôn trôi nhẹ
                const speed = Math.hypot(p.vx, p.vy);
                if (speed < 0.22) {
                    const angle = Math.atan2(p.vy, p.vx) || Math.random() * Math.PI * 2;
                    p.vx = Math.cos(angle) * 0.28;
                    p.vy = Math.sin(angle) * 0.28;
                }

                if (p.x < 0) { p.x = 0; p.vx = Math.abs(p.vx); }
                if (p.x > width) { p.x = width; p.vx = -Math.abs(p.vx); }
                if (p.y < 0) { p.y = 0; p.vy = Math.abs(p.vy); }
                if (p.y > height) { p.y = height; p.vy = -Math.abs(p.vy); }

                // Nối các chùm sáng gần nhau
                for (let j = i + 1; j < nodes.length; j++) {
                    const q = nodes[j];
                    const d = Math.hypot(p.x - q.x, p.y - q.y);
                    if (d < linkDist) {
                        const lineAlpha = (1 - d / linkDist) * (0.12 + boost * 0.32);
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.strokeStyle = `rgba(148, 184, 238, ${lineAlpha.toFixed(3)})`;
                        ctx.lineWidth = 0.7;
                        ctx.stroke();
                    }
                }

                // Vẽ quầng sáng chùm
                const glowRadius = p.radius * (3.6 + boost * 5.2);
                const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, glowRadius);
                grad.addColorStop(0, `rgba(216, 226, 255, ${Math.min(1, p.baseAlpha + boost * 0.75).toFixed(3)})`);
                grad.addColorStop(0.5, `rgba(43, 108, 176, ${(0.24 + boost * 0.45).toFixed(3)})`);
                grad.addColorStop(1, 'rgba(43, 108, 176, 0)');

                ctx.beginPath();
                ctx.arc(p.x, p.y, glowRadius, 0, Math.PI * 2);
                ctx.fillStyle = grad;
                ctx.fill();

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius + boost * 1.4, 0, Math.PI * 2);
                ctx.fillStyle = boost > 0.15 ? '#FFFFFF' : 'rgba(216, 226, 255, 0.8)';
                ctx.fill();
            }

            requestAnimationFrame(animate);
        }

        initCanvas();
        animate();
        window.addEventListener('resize', initCanvas);
    }
});