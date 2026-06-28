    </div><!-- End of container -->

    <!-- AI Assistant -->
    <div class="ai-assistant" id="aiAssistant">
        <i class="fas fa-robot"></i>
    </div>

    <!-- Quantum Creation -->
    <div class="quantum-creation" data-bs-toggle="modal" data-bs-target="#quantumModal">
        <i class="fas fa-plus"></i>
    </div>

    <!-- Quantum Modal -->
    <div class="modal fade" id="quantumModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark border border-quantum">
                <div class="modal-header border-bottom border-quantum">
                    <h5 class="modal-title text-quantum">Quick Action</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="d-grid gap-2">
                        <a href="add_lead.php" class="quantum-btn text-center">
                            <i class="fas fa-user-plus me-2"></i>Add New Lead
                        </a>
                        <a href="add_followup.php" class="quantum-btn text-center">
                            <i class="fas fa-calendar-plus me-2"></i>Schedule Followup
                        </a>
                        <?php if(isSuperAdmin()): ?>
                        <a href="import.php" class="quantum-btn text-center">
                            <i class="fas fa-file-import me-2"></i>Import CSV
                        </a>
                        <a href="users.php" class="quantum-btn text-center">
                            <i class="fas fa-users me-2"></i>Manage Team
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // LEAP Quantum Core System
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Quantum Interface
            initQuantumInterface();
            
            // Create Neural Connections
            createNeuralConnections();
            
            // Mobile Menu Toggle
            const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
            const navMenu = document.querySelector('.nav-menu');
            
            if (mobileMenuBtn && navMenu) {
                mobileMenuBtn.addEventListener('click', function() {
                    navMenu.classList.toggle('active');
                });
            }
            
            // AI Assistant
            const aiAssistant = document.getElementById('aiAssistant');
            if (aiAssistant) {
                aiAssistant.addEventListener('click', function() {
                    this.classList.toggle('active');
                    if (this.classList.contains('active')) {
                        this.innerHTML = `
                            <div class="p-4 h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="text-quantum mb-0">LEAP AI Assistant</h4>
                                    <button class="quantum-btn btn-sm" onclick="this.closest('.ai-assistant').classList.remove('active')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div class="quantum-card mb-3">
                                    <h6 class="text-success mb-2"><i class="fas fa-chart-line me-2"></i>Market Intelligence Active</h6>
                                    <p class="small mb-0">Monitoring 47 market variables in real-time</p>
                                </div>
                                <div class="quantum-card mb-3">
                                    <h6 class="text-warning mb-2"><i class="fas fa-bell me-2"></i>High-Priority Alert</h6>
                                    <p class="small mb-0">Multiple high-conversion leads detected</p>
                                </div>
                                <div class="quantum-card mb-4">
                                    <h6 class="text-info mb-2"><i class="fas fa-lightbulb me-2"></i>AI Recommendation</h6>
                                    <p class="small mb-0">Focus on leads with 85%+ AI score for maximum conversion</p>
                                </div>
                                <div class="mt-auto">
                                    <div class="entity-actions">
                                        <a href="leads.php" class="quantum-btn w-100 mb-2">
                                            <i class="fas fa-bolt me-2"></i>Execute AI Strategy
                                        </a>
                                        <a href="reports.php" class="quantum-btn w-100">
                                            <i class="fas fa-chart-bar me-2"></i>View Market Analytics
                                        </a>
                                    </div>
                                </div>
                            </div>
                        `;
                    } else {
                        this.innerHTML = '<i class="fas fa-robot"></i>';
                    }
                });
            }
            
            // Neural Entity Interactions
            const neuralEntities = document.querySelectorAll('.neural-entity');
            neuralEntities.forEach(entity => {
                entity.addEventListener('click', function(e) {
                    if (!e.target.classList.contains('quantum-btn') && !e.target.closest('.quantum-btn')) {
                        this.style.transform = 'scale(1.03)';
                        this.style.borderColor = 'rgba(0, 102, 255, 0.5)';
                        this.style.boxShadow = '0 0 25px rgba(0, 102, 255, 0.3)';
                        
                        setTimeout(() => {
                            this.style.transform = '';
                            this.style.borderColor = '';
                            this.style.boxShadow = '';
                        }, 300);
                    }
                });
            });
            
            // Quantum Interface Animation
            function initQuantumInterface() {
                const canvas = document.getElementById('quantumCanvas');
                if (!canvas) return;
                
                const ctx = canvas.getContext('2d');
                
                function resizeCanvas() {
                    canvas.width = window.innerWidth;
                    canvas.height = window.innerHeight;
                }
                
                resizeCanvas();
                window.addEventListener('resize', resizeCanvas);
                
                const particles = [];
                const particleCount = 50;
                
                for (let i = 0; i < particleCount; i++) {
                    particles.push({
                        x: Math.random() * canvas.width,
                        y: Math.random() * canvas.height,
                        vx: (Math.random() - 0.5) * 0.5,
                        vy: (Math.random() - 0.5) * 0.5,
                        radius: Math.random() * 2 + 1,
                        color: `rgba(${Math.random() * 100 + 155}, ${Math.random() * 100 + 155}, 255, ${Math.random() * 0.3 + 0.1})`
                    });
                }
                
                function animate() {
                    ctx.fillStyle = 'rgba(5, 5, 8, 0.05)';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    
                    particles.forEach(particle => {
                        particle.x += particle.vx;
                        particle.y += particle.vy;
                        
                        if (particle.x < 0 || particle.x > canvas.width) particle.vx *= -1;
                        if (particle.y < 0 || particle.y > canvas.height) particle.vy *= -1;
                        
                        ctx.beginPath();
                        ctx.arc(particle.x, particle.y, particle.radius, 0, Math.PI * 2);
                        ctx.fillStyle = particle.color;
                        ctx.fill();
                    });
                    
                    requestAnimationFrame(animate);
                }
                
                animate();
            }
            
            function createNeuralConnections() {
                const connections = document.getElementById('neuralConnections');
                if (!connections) return;
                
                const connectionCount = 12;
                
                for (let i = 0; i < connectionCount; i++) {
                    const connection = document.createElement('div');
                    connection.className = 'connection';
                    
                    const startX = Math.random() * window.innerWidth;
                    const startY = Math.random() * window.innerHeight;
                    const endX = Math.random() * window.innerWidth;
                    const endY = Math.random() * window.innerHeight;
                    
                    const length = Math.sqrt(Math.pow(endX - startX, 2) + Math.pow(endY - startY, 2));
                    const angle = Math.atan2(endY - startY, endX - startX) * 180 / Math.PI;
                    
                    connection.style.width = length + 'px';
                    connection.style.left = startX + 'px';
                    connection.style.top = startY + 'px';
                    connection.style.transform = `rotate(${angle}deg)`;
                    connection.style.animationDelay = Math.random() * 5 + 's';
                    
                    connections.appendChild(connection);
                }
            }
            
            // AI Score animations (visual only)
            setInterval(() => {
                const aiScores = document.querySelectorAll('.entity-ai-score');
                aiScores.forEach(score => {
                    score.style.transform = 'scale(1.2)';
                    setTimeout(() => {
                        score.style.transform = 'scale(1)';
                    }, 300);
                });
            }, 8000);
        });
    </script>
</body>
</html>