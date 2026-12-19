<footer class="site-footer" id="support">
    <div class="container">
        <div class="row g-4 justify-content-between">
            <div class="col-md-5 col-lg-4">
                <div class="footer-brand-wrap">
                    <a class="footer-brand" href="<?= base_url() ?>">
                        <img src="<?= base_url('assets/images/atlanta-mark.svg') ?>" width="26" height="26" alt="Atlanta Systems">
                        <strong>ATLANTA</strong> <span>SYSTEMS</span>
                    </a>
                </div>
                <p class="footer-desc">Next-generation hardware telematics, IoT tracking platforms, and mission-critical technical resources.</p>
            </div>
            
            <div class="col-6 col-md-3 col-lg-2">
                <div class="footer-nav-title">Quick Links</div>
                <ul class="footer-links-list">
                    <li><a href="<?= site_url('products') ?>">Product Directory</a></li>
                    <li><a href="<?= site_url('downloads') ?>">Firmware & Downloads</a></li>
                    <li><a href="#about">About Platform</a></li>
                    <li><a href="<?= site_url('register') ?>">Request Documentation Access</a></li>
                    <li><a href="<?= site_url('admin/login') ?>">Staff & Admin Portal</a></li>
                </ul>
            </div>
            
            <div class="col-md-4 col-lg-3">
                <div class="footer-nav-title">Platform Status</div>
                <div class="system-status-pill mb-3">
                    <span class="status-dot"></span>
                    <span>Documentation Systems Operational</span>
                </div>
                <p class="small text-muted mb-0">Knowledge connects people, fleets, and hardware intelligence together.</p>
            </div>
        </div>
        
        <div class="footer-bottom-bar">
            <div>&copy; <?= date('Y') ?> Atlanta Systems Private Limited. All rights reserved.</div>
            <div class="d-flex gap-3">
                <span class="text-muted">Enterprise Wiki Portal v4.7</span>
            </div>
        </div>
    </div>
</footer>
