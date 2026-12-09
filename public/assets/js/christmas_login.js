/**
 * PolyMee — Christmas Login 3D Visuals & Particle Engine
 * - SnowfallCanvas: 3-depth-layer Canvas 2D snowfall (Far / Mid / Foreground)
 *   using requestAnimationFrame + delta time, visibilitychange pause, and
 *   prefers-reduced-motion support.
 * - LightTrailParticles: Subtle golden sparkle particles orbiting the PolyMee ornament.
 */
(function (global) {
    'use strict';

    const reducedMotionQuery = global.matchMedia('(prefers-reduced-motion: reduce)');

    class SnowfallCanvas {
        constructor(canvasId) {
            this.canvas = document.getElementById(canvasId);
            this.ctx = this.canvas ? this.canvas.getContext('2d') : null;
            this.particles = [];
            this.rafId = null;
            this.lastTs = 0;
            this.width = 0;
            this.height = 0;
            this.dpr = 1;
            this.isRunning = false;
            this.boundResize = () => this.resize();
            this.boundVisibility = () => this.handleVisibility();
        }

        init() {
            if (!this.canvas || !this.ctx || reducedMotionQuery.matches) return;
            this.resize();
            this.spawnParticles();
            global.addEventListener('resize', this.boundResize, { passive: true });
            document.addEventListener('visibilitychange', this.boundVisibility);
            if (document.visibilityState !== 'hidden') {
                this.start();
            }
        }

        getTargetCount() {
            const w = global.innerWidth || 1280;
            if (w < 768) return 26;
            if (w < 1200) return 52;
            return 78;
        }

        resize() {
            if (!this.canvas) return;
            this.dpr = Math.min(global.devicePixelRatio || 1, 2);
            this.width = global.innerWidth;
            this.height = global.innerHeight;
            this.canvas.width = Math.floor(this.width * this.dpr);
            this.canvas.height = Math.floor(this.height * this.dpr);
            this.canvas.style.width = this.width + 'px';
            this.canvas.style.height = this.height + 'px';
            if (this.ctx) {
                this.ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
            }
            const target = this.getTargetCount();
            if (Math.abs(this.particles.length - target) > 10) {
                this.spawnParticles();
            }
        }

        createParticle(layer, randomY = false) {
            // layer 0: Far, layer 1: Mid, layer 2: Foreground
            const cfg = layer === 0
                ? { rMin: 1.0, rMax: 1.9, vyMin: 18, vyMax: 32, opMin: 0.22, opMax: 0.42, swayAmp: 6, blur: 0 }
                : (layer === 1
                    ? { rMin: 2.0, rMax: 3.3, vyMin: 36, vyMax: 58, opMin: 0.45, opMax: 0.72, swayAmp: 16, blur: 0.5 }
                    : { rMin: 3.6, rMax: 5.6, vyMin: 64, vyMax: 96, opMin: 0.58, opMax: 0.85, swayAmp: 24, blur: 1.8 });

            const r = cfg.rMin + Math.random() * (cfg.rMax - cfg.rMin);
            return {
                layer,
                x: Math.random() * (this.width || 1280),
                y: randomY ? Math.random() * (this.height || 800) : -r * 3,
                r,
                vy: cfg.vyMin + Math.random() * (cfg.vyMax - cfg.vyMin),
                vxDrift: (Math.random() - 0.35) * 10,
                swayAmp: cfg.swayAmp * (0.6 + Math.random() * 0.7),
                swayFreq: 0.7 + Math.random() * 1.1,
                phase: Math.random() * Math.PI * 2,
                opacity: cfg.opMin + Math.random() * (cfg.opMax - cfg.opMin),
                blur: cfg.blur
            };
        }

        spawnParticles() {
            const total = this.getTargetCount();
            const farCount = Math.round(total * 0.48);
            const midCount = Math.round(total * 0.38);
            const fgCount = Math.max(4, total - farCount - midCount);

            this.particles = [];
            for (let i = 0; i < farCount; i++) this.particles.push(this.createParticle(0, true));
            for (let i = 0; i < midCount; i++) this.particles.push(this.createParticle(1, true));
            for (let i = 0; i < fgCount; i++) this.particles.push(this.createParticle(2, true));
        }

        handleVisibility() {
            if (document.visibilityState === 'hidden') {
                this.stop();
            } else {
                this.start();
            }
        }

        start() {
            if (this.isRunning || reducedMotionQuery.matches) return;
            this.isRunning = true;
            this.lastTs = performance.now();
            const loop = (now) => {
                if (!this.isRunning) return;
                const dt = Math.min(0.05, (now - this.lastTs) / 1000);
                this.lastTs = now;
                this.update(dt, now / 1000);
                this.draw();
                this.rafId = global.requestAnimationFrame(loop);
            };
            this.rafId = global.requestAnimationFrame(loop);
        }

        stop() {
            this.isRunning = false;
            if (this.rafId) {
                global.cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }
        }

        update(dt, elapsedSec) {
            for (let i = 0; i < this.particles.length; i++) {
                const p = this.particles[i];
                p.y += p.vy * dt;
                p.x += (p.vxDrift + Math.sin(elapsedSec * p.swayFreq + p.phase) * p.swayAmp) * dt;

                if (p.y > this.height + 12) {
                    this.particles[i] = this.createParticle(p.layer, false);
                } else if (p.x > this.width + 16) {
                    p.x = -12;
                } else if (p.x < -16) {
                    p.x = this.width + 12;
                }
            }
        }

        draw() {
            if (!this.ctx) return;
            this.ctx.clearRect(0, 0, this.width, this.height);

            for (let i = 0; i < this.particles.length; i++) {
                const p = this.particles[i];
                const grad = this.ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r + p.blur);
                grad.addColorStop(0, `rgba(255, 255, 255, ${p.opacity})`);
                grad.addColorStop(0.55, `rgba(241, 248, 255, ${p.opacity * 0.72})`);
                grad.addColorStop(1, 'rgba(255, 255, 255, 0)');

                this.ctx.fillStyle = grad;
                this.ctx.beginPath();
                this.ctx.arc(p.x, p.y, p.r + p.blur, 0, Math.PI * 2);
                this.ctx.fill();
            }
        }

        destroy() {
            this.stop();
            global.removeEventListener('resize', this.boundResize);
            document.removeEventListener('visibilitychange', this.boundVisibility);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const snow = new SnowfallCanvas('xmasSnowfallCanvas');
        snow.init();
        global.PolyMeeChristmasSnow = snow;
    });
})(window);
