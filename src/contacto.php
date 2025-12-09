<?php
require_once 'includes/config.php';
$pageTitle = "Contacto - Bandera Shopping";
require_once 'includes/header.php';
?>

<!-- Hero Contacto -->
<section class="hero-contacto py-5" aria-labelledby="contacto-title">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 mx-auto text-center">
                <h1 id="contacto-title" class="contacto-title">¿Tienes alguna pregunta?</h1>
                <p class="contacto-subtitle">Estamos aquí para ayudarte. Contacta con nosotros de cualquier forma que
                    prefieras.</p>
            </div>
        </div>
    </div>
</section>

<!-- Contacto Container -->
<section class="contacto-section py-5" aria-labelledby="contacto-info-title">
    <div class="container">
        <div class="row g-4">
            <!-- Información de Contacto -->
            <div class="col-lg-4">
                <h2 id="contacto-info-title" class="visually-hidden">Información de contacto</h2>
                <div class="contacto-info-card" role="region" aria-label="Información de ubicación">
                    <div class="info-icon" aria-hidden="true">
                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                    </div>
                    <h3 class="info-title">Ubicación</h3>
                    <address class="info-text">
                        Bandera Shopping<br>
                        Av. Principal 1234<br>
                        Buenos Aires, Argentina
                    </address>
                </div>

                <div class="contacto-info-card" role="region" aria-label="Información de teléfono">
                    <div class="info-icon" aria-hidden="true">
                        <i class="fas fa-phone" aria-hidden="true"></i>
                    </div>
                    <h3 class="info-title">Teléfono</h3>
                    <p class="info-text">
                        <a href="tel:+5491123456789" aria-label="Llamar al +54 (911) 2345-6789">+54 (911) 2345-6789</a><br>
                        <a href="tel:+5493414123456" aria-label="Llamar al (0341) 412-3456">(0341) 412-3456</a>
                    </p>
                </div>

                <div class="contacto-info-card" role="region" aria-label="Información de correo electrónico">
                    <div class="info-icon" aria-hidden="true">
                        <i class="fas fa-envelope" aria-hidden="true"></i>
                    </div>
                    <h3 class="info-title">Email</h3>
                    <p class="info-text">
                        <a href="mailto:info@banderashopping.com" aria-label="Enviar correo a info@banderashopping.com">info@banderashopping.com</a><br>
                        <a href="mailto:soporte@banderashopping.com" aria-label="Enviar correo a soporte@banderashopping.com">soporte@banderashopping.com</a>
                    </p>
                </div>

                <div class="contacto-info-card" role="region" aria-label="Información de horario">
                    <div class="info-icon" aria-hidden="true">
                        <i class="fas fa-clock" aria-hidden="true"></i>
                    </div>
                    <h3 class="info-title">Horario</h3>
                    <p class="info-text">
                        <time datetime="Mo-Fr 10:00-20:00">Lunes - Viernes: 10:00 - 20:00</time><br>
                        <time datetime="Sa 10:00-21:00">Sábado: 10:00 - 21:00</time><br>
                        <time datetime="Su 10:00-20:00">Domingo: 10:00 - 20:00</time>
                    </p>
                </div>
            </div>

            <!-- Formulario de Contacto -->
            <div class="col-lg-8">
                <div class="contacto-form-card" role="region" aria-labelledby="form-title">
                    <h2 id="form-title" class="form-title">Envíanos un mensaje</h2>
                    <p class="form-subtitle" id="form-subtitle">Te responderemos en el menor tiempo posible</p>

                    <form class="contacto-form" id="contactoForm" method="POST" action="#" 
                          aria-labelledby="form-title" aria-describedby="form-subtitle">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="nombre" class="form-label">Nombre completo</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="nombre" 
                                       name="nombre" 
                                       required
                                       placeholder="Tu nombre completo"
                                       aria-required="true"
                                       aria-describedby="nombre-help">
                                <small id="nombre-help" class="visually-hidden">Ingresa tu nombre completo</small>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="email" class="form-label">Correo electrónico</label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" 
                                       required
                                       placeholder="tu@email.com"
                                       aria-required="true"
                                       aria-describedby="email-help">
                                <small id="email-help" class="visually-hidden">Ingresa tu dirección de correo electrónico</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="telefono" class="form-label">Teléfono <span class="text-muted">(Opcional)</span></label>
                            <input type="tel" 
                                   class="form-control" 
                                   id="telefono" 
                                   name="telefono"
                                   placeholder="+54 (911) 2345-6789"
                                   aria-describedby="telefono-help">
                            <small id="telefono-help" class="visually-hidden">Ingresa tu número de teléfono si deseas que te contactemos por esta vía</small>
                        </div>

                        <div class="form-group">
                            <label for="asunto" class="form-label">Asunto del mensaje</label>
                            <select class="form-control" 
                                    id="asunto" 
                                    name="asunto" 
                                    required
                                    aria-required="true"
                                    aria-describedby="asunto-help">
                                <option value="">Selecciona un asunto</option>
                                <option value="consulta">Consulta General</option>
                                <option value="promocion">Promociones</option>
                                <option value="local">Información de Locales</option>
                                <option value="soporte">Soporte Técnico</option>
                                <option value="sugerencia">Sugerencia o Comentario</option>
                                <option value="otro">Otro</option>
                            </select>
                            <small id="asunto-help" class="visually-hidden">Selecciona el motivo de tu contacto</small>
                        </div>

                        <div class="form-group">
                            <label for="mensaje" class="form-label">Mensaje</label>
                            <textarea class="form-control" 
                                      id="mensaje" 
                                      name="mensaje" 
                                      rows="5" 
                                      required
                                      placeholder="Cuéntanos cómo podemos ayudarte..."
                                      aria-required="true"
                                      aria-describedby="mensaje-help"></textarea>
                            <small id="mensaje-help" class="visually-hidden">Escribe tu mensaje aquí</small>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   id="terminos" 
                                   name="terminos" 
                                   required
                                   aria-required="true"
                                   aria-describedby="terminos-help">
                            <label class="form-check-label" for="terminos">
                                Acepto los <a href="#" class="link-terminos" aria-label="Leer términos y condiciones">términos y condiciones</a>
                            </label>
                            <small id="terminos-help" class="visually-hidden">Debes aceptar los términos y condiciones para enviar el formulario</small>
                        </div>

                        <button type="submit" class="btn-submit" aria-label="Enviar mensaje de contacto">
                            <i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Enviar Mensaje
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mapa -->
<section class="mapa-section py-5" aria-labelledby="mapa-title">
    <div class="container">
        <h2 id="mapa-title" class="section-title text-center mb-5">Encuéntranos</h2>
        <div class="mapa-container">
            <iframe
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d107131.6470342566!2d-60.73285344589839!3d-32.9533466790198!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x95b6539335d7d0ab%3A0x7c2d0bdc26b5dd49!2sRosario%2C%20Santa%20Fe!5e0!3m2!1ses!2sar!4v1234567890"
                width="100%" 
                height="450" 
                style="border:0;" 
                allowfullscreen="" 
                loading="lazy"
                title="Mapa de ubicación de Bandera Shopping en Rosario, Santa Fe"
                aria-label="Mapa interactivo con la ubicación de Bandera Shopping en Rosario, Santa Fe"
                referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
        <div class="mapa-text mt-3">
            <p class="text-center">
                <strong>Dirección:</strong> Av. Principal 1234, Rosario, Santa Fe, Argentina<br>
                <a href="https://maps.google.com/?q=Av.+Principal+1234,+Rosario,+Santa+Fe,+Argentina" 
                   class="btn btn-link" 
                   aria-label="Abrir ubicación en Google Maps">
                    Ver en Google Maps
                </a>
            </p>
        </div>
    </div>
</section>

<!-- Redes Sociales -->
<section class="redes-section py-5" aria-labelledby="redes-title">
    <div class="container">
        <div class="row text-center">
            <div class="col-12">
                <h2 id="redes-title" class="section-title mb-4">Síguenos</h2>
                <p class="section-subtitle mb-4">Mantente conectado con nosotros en redes sociales</p>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-auto">
                <div class="redes-container" role="list" aria-label="Redes sociales">
                    <a href="#" 
                       class="red-link facebook" 
                       role="listitem"
                       aria-label="Síguenos en Facebook">
                        <i class="fab fa-facebook-f" aria-hidden="true"></i>
                        <span class="visually-hidden">Facebook</span>
                    </a>
                    <a href="#" 
                       class="red-link instagram" 
                       role="listitem"
                       aria-label="Síguenos en Instagram">
                        <i class="fab fa-instagram" aria-hidden="true"></i>
                        <span class="visually-hidden">Instagram</span>
                    </a>
                    <a href="#" 
                       class="red-link twitter" 
                       role="listitem"
                       aria-label="Síguenos en Twitter">
                        <i class="fab fa-twitter" aria-hidden="true"></i>
                        <span class="visually-hidden">Twitter</span>
                    </a>
                    <a href="#" 
                       class="red-link whatsapp" 
                       role="listitem"
                       aria-label="Contáctanos por WhatsApp">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                        <span class="visually-hidden">WhatsApp</span>
                    </a>
                    <a href="#" 
                       class="red-link linkedin" 
                       role="listitem"
                       aria-label="Síguenos en LinkedIn">
                        <i class="fab fa-linkedin-in" aria-hidden="true"></i>
                        <span class="visually-hidden">LinkedIn</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>


<link rel="stylesheet" href="css/contacto.css">


<?php
require_once 'includes/footer.php';
?>