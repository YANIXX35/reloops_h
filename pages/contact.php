<?php
/**
 * Page Contact - RELOOPS
 * Formulaire de contact et localisation
 */

$page_title = "Contact - RELOOPS";
?>
<div class="page-header">
    <h1 class="page-title">Contactez-nous</h1>
    <p class="page-subtitle">Nous sommes là pour répondre à vos questions et vous accompagner dans votre démarche anti-gaspillage</p>
</div>

<div class="page-content">
    <div class="section">
        <h2 class="section-title">Envoyez-nous un message</h2>
        <p class="section-subtitle">Une question ? Une suggestion ? Notre équipe vous répond dans les plus brefs délais</p>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <strong>Merci !</strong> Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Erreur !</strong> Une erreur est survenue lors de l'envoi de votre message. Veuillez réessayer.
            </div>
        <?php endif; ?>
        
        <div class="contact-container">
            <div class="contact-form-container">
                <form method="POST" action="contact_process.php" class="contact-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">
                                <i class="fas fa-user"></i> Nom complet *
                            </label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   class="form-control" 
                                   placeholder="Votre nom et prénom" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">
                                <i class="fas fa-envelope"></i> Email *
                            </label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   class="form-control" 
                                   placeholder="votre.email@example.com" 
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">
                                <i class="fas fa-phone"></i> Téléphone
                            </label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   class="form-control" 
                                   placeholder="+225 00 00 00 00 00">
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">
                                <i class="fas fa-tag"></i> Sujet *
                            </label>
                            <select id="subject" name="subject" class="form-control" required>
                                <option value="">Choisissez un sujet</option>
                                <option value="information">Demande d'information</option>
                                <option value="inscription">Problème d'inscription</option>
                                <option value="partenariat">Proposition de partenariat</option>
                                <option value="technique">Problème technique</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">
                            <i class="fas fa-message"></i> Message *
                        </label>
                        <textarea id="message" 
                                  name="message" 
                                  class="form-control" 
                                  rows="6" 
                                  placeholder="Décrivez votre demande en détail..." 
                                  required></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-paper-plane me-2"></i>Envoyer le message
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="contact-info">
                <div class="info-card">
                    <h3><i class="fas fa-map-marker-alt"></i> Adresse</h3>
                    <p>Cocody, Abidjan<br>Côte d'Ivoire</p>
                </div>
                
                <div class="info-card">
                    <h3><i class="fas fa-phone"></i> Téléphone</h3>
                    <p>+225 01 43 87 53 02</p>
                </div>
                
                <div class="info-card">
                    <h3><i class="fas fa-envelope"></i> Email</h3>
                    <p>contact@reloops.ci</p>
                </div>
                
                <div class="info-card">
                    <h3><i class="fas fa-clock"></i> Horaires</h3>
                    <p>Lundi - Vendredi: 8h - 18h<br>Samedi: 9h - 12h</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="section">
        <h2 class="section-title">Notre localisation</h2>
        <p class="section-subtitle">Retrouvez-nous dans nos locaux pour discuter de vos projets</p>
        
        <div class="map-container">
            <div class="map-wrapper">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m10!1m8!1m3!1d254235.57950854138!2d-3.981312!3d5.3510144!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sfr!2sci!4v1772038727466!5m2!1sfr!2sci" 
                    width="100%" 
                    height="450" 
                    style="border:0; border-radius: 15px;" 
                    allowfullscreen="" 
                    loading="lazy" 
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
            
            <div class="map-info">
                <h3><i class="fas fa-location-dot"></i> Comment nous trouver</h3>
                <ul>
                    <li><strong>En voiture :</strong> Parking disponible sur place</li>
                    <li><strong>En transport en commun :</strong> Ligne SOTRA Cocody</li>
                    <li><strong>À proximité :</strong> Centre commercial, restaurants</li>
                    <li><strong>Accès PMR :</strong> Entrée adaptée et ascenseur</li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="section">
        <h2 class="section-title">Questions fréquentes</h2>
        <div class="faq-grid">
            <div class="faq-card">
                <h3><i class="fas fa-question-circle"></i> Comment s'inscrire sur RELOOPS ?</h3>
                <p>L'inscription est simple et gratuite. Choisissez votre profil (acheteur, vendeur ou transformateur) et remplissez le formulaire en quelques minutes.</p>
            </div>
            
            <div class="faq-card">
                <h3><i class="fas fa-question-circle"></i> RELOOPS est-il vraiment gratuit ?</h3>
                <p>Oui, l'inscription et l'utilisation de base sont gratuites. Des fonctionnalités premium sont disponibles pour les professionnels.</p>
            </div>
            
            <div class="faq-card">
                <h3><i class="fas fa-question-circle"></i> Comment garantir la qualité des produits ?</h3>
                <p>Nous vérifions chaque vendeur et mettons en place un système de notation et de validation pour assurer la qualité.</p>
            </div>
            
            <div class="faq-card">
                <h3><i class="fas fa-question-circle"></i> Que faire en cas de litige ?</h3>
                <p>Notre équipe de support est disponible pour médier et trouver des solutions équitables pour toutes les parties.</p>
            </div>
        </div>
    </div>
</div>

<style>
/* Contact Form Styles */
.contact-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 40px;
    margin-top: 40px;
}

.contact-form-container {
    background: white;
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

.contact-form {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-weight: 600;
    color: var(--soil);
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-group label i {
    color: var(--lime);
    width: 20px;
}

.form-control {
    padding: 12px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 1rem;
    transition: all 0.3s ease;
    font-family: inherit;
}

.form-control:focus {
    outline: none;
    border-color: var(--lime);
    box-shadow: 0 0 0 0.2rem rgba(168,212,85,0.25);
}

.form-actions {
    text-align: center;
    margin-top: 20px;
}

.btn-submit {
    background: var(--lime);
    color: var(--soil);
    padding: 15px 40px;
    border: none;
    border-radius: 50px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.btn-submit:hover {
    background: var(--leaf);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(168,212,85,0.3);
}

/* Contact Info */
.contact-info {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.info-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

.info-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.info-card h3 {
    color: var(--soil);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-card h3 i {
    color: var(--lime);
}

.info-card p {
    color: var(--moss);
    line-height: 1.6;
    margin: 0;
}

/* Map Styles */
.map-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 40px;
    margin-top: 40px;
}

.map-wrapper {
    background: white;
    border-radius: 20px;
    padding: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

.map-info {
    background: white;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.map-info h3 {
    color: var(--soil);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.map-info h3 i {
    color: var(--lime);
}

.map-info ul {
    list-style: none;
    padding: 0;
}

.map-info li {
    color: var(--moss);
    margin-bottom: 15px;
    padding-left: 20px;
    position: relative;
}

.map-info li::before {
    content: '•';
    color: var(--lime);
    font-weight: bold;
    position: absolute;
    left: 0;
}

/* FAQ Styles */
.faq-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
    margin-top: 40px;
}

.faq-card {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

.faq-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.faq-card h3 {
    color: var(--soil);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.faq-card h3 i {
    color: var(--lime);
}

.faq-card p {
    color: var(--moss);
    line-height: 1.6;
    margin: 0;
}

/* Alert Styles */
.alert {
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Responsive */
@media (max-width: 968px) {
    .contact-container,
    .map-container {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
}

@media (max-width: 768px) {
    .contact-form-container {
        padding: 25px;
    }
    
    .map-wrapper iframe {
        height: 300px;
    }
    
    .faq-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}
</style>
