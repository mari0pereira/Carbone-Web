// Aguarda o carregamento completo do DOM
document.addEventListener('DOMContentLoaded', function() {
    
    // Animação de scroll reveal para os cards
    const observerOptions = {
        threshold: 0.2,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Observa todos os cards da equipe
    const teamCards = document.querySelectorAll('.team-card');
    teamCards.forEach(card => {
        observer.observe(card);
    });

    // Observa a seção "Sobre"
    const aboutSection = document.querySelector('.about-section');
    if (aboutSection) {
        observer.observe(aboutSection);
    }

    // Botão "Voltar ao Topo"
    const scrollTopBtn = document.getElementById('scrollTop');
    
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            scrollTopBtn.classList.add('visible');
        } else {
            scrollTopBtn.classList.remove('visible');
        }
    });

    scrollTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });

    // Efeito parallax suave no scroll
    window.addEventListener('scroll', function() {
        const scrolled = window.pageYOffset;
        const parallaxElements = document.querySelectorAll('.card-image img');
        
        parallaxElements.forEach(element => {
            const speed = 0.5;
            element.style.transform = `translateY(${scrolled * speed * 0.1}px)`;
        });
    });

    // Adiciona efeito de hover nos cards com delay
    teamCards.forEach((card, index) => {
        card.addEventListener('mouseenter', function() {
            this.style.transitionDelay = '0s';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transitionDelay = `${index * 0.05}s`;
        });
    });

    // Animação de digitação para o título da missão
    const missionTitle = document.querySelector('.mission-title');
    if (missionTitle) {
        const text = missionTitle.textContent;
        missionTitle.textContent = '';
        let index = 0;

        const missionObserver = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const typingInterval = setInterval(() => {
                        if (index < text.length) {
                            missionTitle.textContent += text.charAt(index);
                            index++;
                        } else {
                            clearInterval(typingInterval);
                        }
                    }, 80);
                    missionObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        missionObserver.observe(missionTitle);
    }

    // Adiciona contador de cards carregados (console)
    let cardsLoaded = 0;
    teamCards.forEach(card => {
        card.addEventListener('animationend', function() {
            cardsLoaded++;
            if (cardsLoaded === teamCards.length) {
                console.log('Todos os cards da equipe foram carregados!');
            }
        });
    });

    // Efeito de ripple ao clicar nos cards
    teamCards.forEach(card => {
        card.addEventListener('click', function(e) {
            const ripple = document.createElement('div');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;

            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple-effect');

            this.appendChild(ripple);

            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

    // Adiciona CSS para o efeito ripple dinamicamente
    const style = document.createElement('style');
    style.textContent = `
        .team-card {
            position: relative;
            overflow: hidden;
        }
        .ripple-effect {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            transform: scale(0);
            animation: ripple-animation 0.6s ease-out;
            pointer-events: none;
        }
        @keyframes ripple-animation {
            to {
                transform: scale(2);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);

    // Log de carregamento
    console.log('Página Sobre.php carregada com sucesso!');
    console.log(`Total de membros da equipe: ${teamCards.length}`);
});

// Função para suavizar o scroll em links âncora
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Performance: reduz a frequência de eventos de scroll
let ticking = false;
function optimizedScroll(callback) {
    if (!ticking) {
        window.requestAnimationFrame(function() {
            callback();
            ticking = false;
        });
        ticking = true;
    }
}

// Detecta modo escuro do sistema (opcional)
if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
    console.log('Modo escuro do sistema detectado - tema já aplicado!');
}