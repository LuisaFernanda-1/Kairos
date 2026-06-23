<footer class="main-footer kairos-footer">
    <div class="kairos-footer-inner">
        <span class="footer-copy">
            &copy; {{ date('Y') }}
            <a href="https://www.instagram.com/alimentosmavi29/" target="_blank" class="footer-link">Kairos</a>
            — Todos los derechos reservados.
        </span>
        <span class="footer-version">
            <i class="fas fa-code"></i> Versión 1.0.0
        </span>
    </div>
</footer>

<style>
.kairos-footer {
    background: #1a1d23 !important;
    border-top: 1px solid rgba(255,255,255,.07) !important;
    padding: 0 !important;
}
.kairos-footer-inner {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1.5rem;
    padding: .85rem 1.5rem;
    flex-wrap: wrap;
}
.footer-copy {
    font-size: .8rem;
    color: rgba(255,255,255,.4);
    font-family: 'Inter', sans-serif;
}
.footer-link {
    color: #cfa63b;
    font-weight: 600;
    text-decoration: none;
}
.footer-link:hover { color: #e0bf6b; text-decoration: none; }
.footer-version {
    font-size: .78rem;
    color: rgba(255,255,255,.25);
    font-family: 'Inter', sans-serif;
}
.footer-version i { margin-right: .3rem; color: #cfa63b; }
</style>
