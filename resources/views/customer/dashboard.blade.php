@extends('layouts.guest')

@section('title', 'Portal Pelanggan - Kafa Advertising')

@section('styles')
<style>
  /* ─── Customer Navbar (Desktop & Mobile) ─── */
  .customer-navbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 6%;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-bottom: 1px solid var(--border-color);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    width: 100%;
    z-index: 1000;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
  }

  .customer-navbar-spacer {
    height: 71px;
    width: 100%;
  }

  @media (max-width: 900px) {
    .customer-navbar-spacer {
      height: 67px;
    }
  }

  .nav-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 19px;
    font-weight: 800;
    color: var(--primary);
    text-decoration: none;
    letter-spacing: -0.5px;
    flex-shrink: 0;
  }

  .brand-icon {
    width: 38px;
    height: 38px;
    background: var(--primary);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 800;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(0, 100, 224, 0.25);
  }

  /* Desktop Menu (Horizontal Links) */
  .nav-desktop-menu {
    display: flex;
    align-items: center;
    gap: 28px;
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .nav-desktop-item {
    margin: 0;
    padding: 0;
    list-style: none;
  }

  .nav-desktop-link {
    display: inline-block;
    font-size: 14.5px;
    font-weight: 600;
    color: #0f172a;
    text-decoration: none;
    padding: 6px 0;
    position: relative;
    transition: color 0.2s ease;
  }

  .nav-desktop-link:hover,
  .nav-desktop-link.active {
    color: var(--primary);
  }

  .nav-desktop-link::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 0;
    height: 2px;
    background: var(--primary);
    transition: width 0.25s ease;
    border-radius: 2px;
  }

  .nav-desktop-link:hover::after,
  .nav-desktop-link.active::after {
    width: 100%;
  }

  /* Portal button (user info) di desktop */
  .nav-desktop-portal {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    color: #10b981;
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.25);
    text-decoration: none;
    transition: all 0.2s ease;
    margin-left: 6px;
    cursor: pointer;
  }

  .nav-desktop-portal:hover {
    background: rgba(16, 185, 129, 0.2);
    border-color: rgba(16, 185, 129, 0.5);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
  }

  /* Mobile Right Wrap */
  .nav-right-mobile {
    display: none;
  }

  /* Menu Toggle Button */
  .menu-toggle-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 18px;
    background: #0f172a;
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 30px;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 1px;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.18);
    transition: all 0.25s ease;
  }

  .menu-toggle-btn:hover {
    background: var(--primary);
    border-color: var(--primary);
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(0, 100, 224, 0.3);
  }

  .menu-burger-icon {
    width: 18px;
    height: 13px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }

  .menu-burger-icon span {
    display: block;
    height: 2px;
    background: #fff;
    border-radius: 2px;
    transition: all 0.3s ease;
  }

  .menu-burger-icon .line-1 { width: 100%; }
  .menu-burger-icon .line-2 { width: 75%; margin-left: auto; }
  .menu-burger-icon .line-3 { width: 100%; }

  .menu-toggle-btn:hover .menu-burger-icon .line-2 {
    width: 100%;
  }

  /* ─── Responsive Switch ─── */
  @media (min-width: 901px) {
    .nav-desktop-menu {
      display: flex !important;
    }
    .nav-right-mobile {
      display: none !important;
    }
  }

  @media (max-width: 900px) {
    .customer-navbar {
      padding: 14px 5%;
    }
    .nav-desktop-menu {
      display: none !important;
    }
    .nav-right-mobile {
      display: flex !important;
      align-items: center;
    }
  }

  /* Side Drawer Backdrop */
  .side-drawer-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(8px);
    z-index: 99998;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.4s ease, visibility 0.4s ease;
  }

  .side-drawer-backdrop.active {
    opacity: 1;
    visibility: visible;
  }

  /* Side Drawer Navigation */
  .side-drawer-nav {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    width: 420px;
    max-width: 90vw;
    background: linear-gradient(180deg, #090e1a 0%, #0f172a 100%);
    color: #fff;
    z-index: 99999;
    box-shadow: -12px 0 40px rgba(0,0,0,0.5);
    transform: translateX(100%);
    transition: transform 0.45s cubic-bezier(0.16, 1, 0.3, 1);
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    border-left: 1px solid rgba(255,255,255,0.08);
  }

  .side-drawer-nav.active {
    transform: translateX(0);
  }

  .drawer-header {
    padding: 24px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid rgba(255,255,255,0.08);
  }

  .drawer-brand {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .drawer-brand-logo {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
  }

  .drawer-brand-title {
    font-size: 16px;
    font-weight: 800;
    color: #fff;
    letter-spacing: -0.3px;
  }

  .drawer-brand-sub {
    font-size: 10px;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 1px;
  }

  .drawer-close-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.12);
    color: #fff;
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
  }

  .drawer-close-btn:hover {
    background: #ef4444;
    border-color: #ef4444;
    transform: rotate(90deg);
  }

  .drawer-body {
    padding: 30px 24px;
    flex: 1;
    display: flex;
    flex-direction: column;
  }

  .drawer-nav-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: #64748b;
    margin-bottom: 16px;
    padding-left: 12px;
  }

  .drawer-menu-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .drawer-menu-item {
    opacity: 0;
    transform: translateY(16px);
    transition: opacity 0.35s ease, transform 0.35s ease;
  }

  .side-drawer-nav.active .drawer-menu-item {
    opacity: 1;
    transform: translateY(0);
  }

  .side-drawer-nav.active .drawer-menu-item:nth-child(1) { transition-delay: 0.06s; }
  .side-drawer-nav.active .drawer-menu-item:nth-child(2) { transition-delay: 0.11s; }
  .side-drawer-nav.active .drawer-menu-item:nth-child(3) { transition-delay: 0.16s; }
  .side-drawer-nav.active .drawer-menu-item:nth-child(4) { transition-delay: 0.21s; }
  .side-drawer-nav.active .drawer-menu-item:nth-child(5) { transition-delay: 0.26s; }
  .side-drawer-nav.active .drawer-menu-item:nth-child(6) { transition-delay: 0.31s; }
  .side-drawer-nav.active .drawer-menu-item:nth-child(7) { transition-delay: 0.36s; }

  .drawer-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 13px 18px;
    border-radius: 12px;
    color: #f1f5f9;
    text-decoration: none;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: -0.2px;
    background: transparent;
    transition: all 0.25s ease;
    border: 1px solid transparent;
  }

  .drawer-link-left {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .drawer-link-num {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    font-family: monospace;
    transition: color 0.25s;
    min-width: 20px;
  }

  .drawer-link-arrow {
    font-size: 14px;
    color: #64748b;
    transform: translateX(-4px);
    opacity: 0;
    transition: all 0.25s;
  }

  .drawer-link:hover {
    background: rgba(37, 99, 235, 0.15);
    border-color: rgba(37, 99, 235, 0.3);
    color: #60a5fa;
    transform: translateX(6px);
  }

  .drawer-link:hover .drawer-link-num {
    color: #60a5fa;
  }

  .drawer-link:hover .drawer-link-arrow {
    opacity: 1;
    transform: translateX(0);
    color: #60a5fa;
  }

  .drawer-link.highlight-customer {
    background: rgba(16, 185, 129, 0.1);
    border-color: rgba(16, 185, 129, 0.2);
    color: #34d399;
  }
  .drawer-link.highlight-customer:hover {
    background: rgba(16, 185, 129, 0.2);
    border-color: rgba(16, 185, 129, 0.4);
    color: #6ee7b7;
  }

  .drawer-link.highlight-admin {
    background: rgba(139, 92, 246, 0.1);
    border-color: rgba(139, 92, 246, 0.2);
    color: #a78bfa;
  }
  .drawer-link.highlight-admin:hover {
    background: rgba(139, 92, 246, 0.2);
    border-color: rgba(139, 92, 246, 0.4);
    color: #c4b5fd;
  }

  .drawer-footer {
    padding: 24px 28px;
    border-top: 1px solid rgba(255,255,255,0.08);
    background: rgba(0,0,0,0.25);
  }

  .drawer-footer-info {
    font-size: 12px;
    color: #94a3b8;
    line-height: 1.6;
    margin-bottom: 16px;
  }

  .drawer-wa-cta {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 20px;
    background: #25d366;
    color: #fff;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 4px 16px rgba(37,211,102,0.3);
    transition: all 0.2s;
  }

  .drawer-wa-cta:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(37,211,102,0.45);
  }

  /* Portal Content */
  .portal-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 24px;
  }

  .welcome-banner {
    background: linear-gradient(135deg, #0d1b3e 0%, #1e1b4b 100%);
    border-radius: 24px;
    padding: 36px 40px;
    color: #ffffff;
    margin-bottom: 32px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(13, 27, 62, 0.15);
  }

  .welcome-banner::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(37, 99, 235, 0.3) 0%, transparent 70%);
    pointer-events: none;
  }

  .welcome-badge {
    display: inline-block;
    padding: 4px 12px;
    background: rgba(255,255,255,0.1);
    color: #60a5fa;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 12px;
  }

  .welcome-title {
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 8px;
    letter-spacing: -0.5px;
  }

  .welcome-subtitle {
    font-size: 14px;
    color: rgba(255,255,255,0.7);
    max-width: 540px;
    line-height: 1.6;
    margin-bottom: 20px;
  }

  .btn-cta-wa {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 22px;
    background: #25d366;
    color: #fff;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4);
    transition: transform 0.2s;
  }

  .btn-cta-wa:hover {
    transform: translateY(-2px);
  }

  /* Grid Layouts */
  .section-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 20px;
    padding: 28px;
    margin-bottom: 32px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.02);
  }

  .section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
  }

  .section-title {
    font-size: 18px;
    font-weight: 800;
    color: var(--text-main);
    display: flex;
    align-items: center;
    gap: 8px;
  }

  /* Table styling */
  .table-responsive {
    overflow-x: auto;
  }

  .table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
  }

  .table th {
    background: var(--bg-main);
    color: var(--text-muted);
    font-weight: 700;
    text-align: left;
    padding: 12px 16px;
    border-bottom: 1px solid var(--border-color);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .table td {
    padding: 16px;
    border-bottom: 1px solid var(--border-color);
    color: var(--text-main);
  }

  .table tr:hover {
    background: rgba(37, 99, 235, 0.02);
  }

  .order-id-badge {
    font-weight: 700;
    color: var(--primary);
  }

  .badge-status {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
  }

  .badge-selesai { background: #d1fae5; color: #065f46; }
  .badge-proses  { background: #dbeafe; color: #1e40af; }
  .badge-pending { background: #fef3c7; color: #92400e; }

  /* ─── Filter Select Dropdowns (Option Value) ─── */
  .filter-select-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
    flex-wrap: wrap;
  }
  .filter-select-col {
    position: relative;
    display: inline-block;
  }
  .filter-select {
    display: block;
    width: auto;
    min-width: 170px;
    padding: 8px 34px 8px 14px;
    font-size: 13.5px;
    font-weight: 600;
    line-height: 1.5;
    color: #1f2937;
    background-color: #ffffff;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23374151' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 11px 11px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(0,0,0,0.04);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    font-family: inherit;
  }
  .filter-select:hover {
    border-color: #9ca3af;
  }
  .filter-select:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
  }

  /* Product Catalog mini */
  .products-mini-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
  }

  .product-mini-card {
    background: var(--bg-main);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    transition: transform 0.2s, box-shadow 0.2s;
  }

  .product-mini-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 20px rgba(37, 99, 235, 0.08);
  }

  .product-mini-icon {
    font-size: 32px;
    margin-bottom: 12px;
  }

  .product-mini-name {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 4px;
    color: var(--text-main);
  }

  .product-mini-price {
    font-size: 16px;
    font-weight: 800;
    color: var(--primary);
    margin-bottom: 8px;
  }

  .product-mini-desc {
    font-size: 12px;
    color: var(--text-muted);
    line-height: 1.5;
    margin-bottom: 16px;
    flex-grow: 1;
  }

  .btn-order-wa {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    padding: 8px;
    background: var(--primary);
    color: #fff;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background 0.2s;
  }

  .btn-order-wa:hover {
    background: var(--primary-hover);
  }

  .empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-muted);
  }

  .empty-icon {
    font-size: 48px;
    margin-bottom: 12px;
  }

  /* Profile Edit Modal */
  .profile-edit-modal {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.7);
    backdrop-filter: blur(6px);
    z-index: 100000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }

  .profile-edit-modal.active {
    display: flex;
  }

  .profile-edit-card {
    background: var(--bg-card);
    border-radius: 20px;
    padding: 24px;
    width: 100%;
    max-width: 480px;
    max-height: 85vh;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    border: 1px solid var(--border-color);
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
  }

  .profile-edit-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
  }

  .profile-edit-title {
    font-size: 20px;
    font-weight: 800;
    color: var(--text-main);
  }

  .profile-edit-close {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--bg-main);
    border: 1px solid var(--border-color);
    color: var(--text-main);
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
  }

  .profile-edit-close:hover {
    background: #ef4444;
    color: #fff;
    border-color: #ef4444;
  }

  .form-group {
    margin-bottom: 20px;
  }

  .form-label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: var(--text-main);
    margin-bottom: 8px;
  }

  .form-input {
    width: 100%;
    padding: 11px 14px;
    border-radius: 10px;
    border: 1px solid var(--border-color);
    background: var(--bg-main);
    color: var(--text-main);
    font-size: 14px;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .form-input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
  }

  .btn-save-profile {
    width: 100%;
    padding: 12px 20px;
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
  }

  .btn-save-profile:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
  }

  @media (max-width: 768px) {
    .portal-content {
      padding: 20px 14px;
    }
    .welcome-banner {
      padding: 24px 18px;
      border-radius: 18px;
    }
    .welcome-title {
      font-size: 22px;
    }
    .section-card {
      padding: 18px 14px;
      border-radius: 16px;
    }
    .section-header {
      flex-wrap: wrap;
      gap: 10px;
    }
    .filter-select-col,
    .filter-select {
      width: 100%;
      min-width: 0;
    }
    .products-mini-grid {
      grid-template-columns: 1fr;
      gap: 14px;
    }
    .table th,
    .table td {
      padding: 10px 12px;
      font-size: 13px;
      white-space: nowrap;
    }
  }

  @media (max-width: 480px) {
    .portal-content {
      padding: 16px 12px;
    }
    .welcome-banner {
      padding: 20px 16px;
    }
    .welcome-title {
      font-size: 20px;
    }
    .section-card {
      padding: 16px 12px;
    }
  }
</style>
@endsection

@section('content')
<!-- Navigation Bar -->
<nav class="customer-navbar">
  <a href="{{ route('home') }}" class="nav-brand">
    <div class="brand-icon">K</div>
    <span>Kafa Advertising</span>
  </a>

  <!-- Desktop Navigation Menu -->
  <ul class="nav-desktop-menu">
    <li class="nav-desktop-item">
      <a href="{{ route('home') }}" class="nav-desktop-link">Beranda</a>
    </li>
    <li class="nav-desktop-item">
      <a href="{{ route('tentang_kami') }}" class="nav-desktop-link">Tentang Kami</a>
    </li>
    <li class="nav-desktop-item">
      <a href="{{ route('katalog') }}" class="nav-desktop-link">Layanan</a>
    </li>
    <li class="nav-desktop-item">
      <a href="{{ route('portofolio') }}" class="nav-desktop-link">Portofolio</a>
    </li>
    <li class="nav-desktop-item">
      <a href="{{ route('artikel') }}" class="nav-desktop-link">Artikel</a>
    </li>
    <li class="nav-desktop-item">
      <a href="{{ route('home') }}#cabang" class="nav-desktop-link">Cabang</a>
    </li>
    <li class="nav-desktop-item">
      <button type="button" class="nav-desktop-portal" onclick="toggleSideNav()" aria-label="Menu Akun">
        <i class="bi bi-person-circle"></i> {{ $user->username }}
      </button>
    </li>
  </ul>

  <!-- Mobile Menu Button -->
  <div class="nav-right-mobile">
    <button type="button" class="menu-toggle-btn" id="menuToggleBtn" onclick="toggleSideNav()" aria-label="Buka Menu Navigasi">
      <span>MENU</span>
      <div class="menu-burger-icon">
        <span class="line-1"></span>
        <span class="line-2"></span>
        <span class="line-3"></span>
      </div>
    </button>
  </div>
</nav>
<div class="customer-navbar-spacer" id="customerNavbarSpacer" aria-hidden="true"></div>

<!-- Side Drawer Backdrop -->
<div class="side-drawer-backdrop" id="sideDrawerBackdrop" onclick="closeSideNav()"></div>

<!-- Side Drawer Navigation -->
<aside class="side-drawer-nav" id="sideDrawerNav" aria-label="Menu Navigasi Samping">
  <div class="drawer-header">
    <div class="drawer-brand">
      <div class="drawer-brand-logo"><i class="bi bi-person-badge-fill" style="color:#fff; font-size:16px;"></i></div>
      <div>
        <div class="drawer-brand-title">Kafa Advertising</div>
        <div class="drawer-brand-sub">Portal Pelanggan</div>
      </div>
    </div>
    <button type="button" class="drawer-close-btn" onclick="closeSideNav()" aria-label="Tutup Menu"><i class="bi bi-x-lg"></i></button>
  </div>

  <div class="drawer-body">
    <div class="drawer-nav-label">Menu Navigasi</div>
    <ul class="drawer-menu-list">
      <li class="drawer-menu-item">
        <a href="{{ route('home') }}" class="drawer-link" onclick="closeSideNav()">
          <div class="drawer-link-left">
            <span class="drawer-link-num">01</span>
            <span><i class="bi bi-house-fill" style="margin-right:6px;"></i> Beranda</span>
          </div>
        </a>
      </li>
      <li class="drawer-menu-item">
        <a href="{{ route('home') }}#kategori" class="drawer-link" onclick="closeSideNav()">
          <div class="drawer-link-left">
            <span class="drawer-link-num">02</span>
            <span><i class="bi bi-tags-fill" style="margin-right:6px;"></i> Kategori Layanan</span>
          </div>
        </a>
      </li>
      <li class="drawer-menu-item">
        <a href="{{ route('katalog') }}" class="drawer-link" onclick="closeSideNav()">
          <div class="drawer-link-left">
            <span class="drawer-link-num">03</span>
            <span><i class="bi bi-grid-fill" style="margin-right:6px;"></i> Katalog & Harga Produk</span>
          </div>
        </a>
      </li>
      <li class="drawer-menu-item">
        <a href="{{ route('portofolio') }}" class="drawer-link" onclick="closeSideNav()">
          <div class="drawer-link-left">
            <span class="drawer-link-num">04</span>
            <span><i class="bi bi-images" style="margin-right:6px;"></i> Portofolio Proyek</span>
          </div>
        </a>
      </li>
      <li class="drawer-menu-item">
        <a href="{{ route('tentang_kami') }}" class="drawer-link" onclick="closeSideNav()">
          <div class="drawer-link-left">
            <span class="drawer-link-num">05</span>
            <span><i class="bi bi-info-circle-fill" style="margin-right:6px;"></i> Tentang Kami</span>
          </div>
        </a>
      </li>
      <li class="drawer-menu-item">
        <a href="{{ route('artikel') }}" class="drawer-link" onclick="closeSideNav()">
          <div class="drawer-link-left">
            <span class="drawer-link-num">06</span>
            <span><i class="bi bi-journal-text" style="margin-right:6px;"></i> Artikel & Panduan</span>
          </div>
        </a>
      </li>
      <li class="drawer-menu-item">
        <a href="{{ route('home') }}#cabang" class="drawer-link" onclick="closeSideNav()">
          <div class="drawer-link-left">
            <span class="drawer-link-num">07</span>
            <span><i class="bi bi-building" style="margin-right:6px;"></i> Lokasi Showroom & Maps</span>
          </div>
        </a>
      </li>
      <li class="drawer-menu-item">
        <a href="{{ route('login.admin') }}" class="drawer-link highlight-admin" onclick="closeSideNav()">
          <div class="drawer-link-left">
            <span class="drawer-link-num">08</span>
            <span><i class="bi bi-shield-lock" style="margin-right:6px;"></i> Login Admin & Staff</span>
          </div>
        </a>
      </li>
    </ul>

    <!-- User Profile Section in Drawer -->
    <div style="margin-top: 24px; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.08);">
      <div class="drawer-nav-label">Akun Saya</div>
      <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px; padding: 12px; background: rgba(255,255,255,0.05); border-radius: 12px;">
        <div style="width: 40px; height: 40px; background: #2563eb; color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 800;">
          {{ strtoupper(substr($user->username, 0, 1)) }}
        </div>
        <div style="flex: 1; min-width: 0;">
          <div style="font-size: 14px; font-weight: 700; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $user->username }}</div>
          <div style="font-size: 11px; color: #94a3b8;"><i class="bi bi-person-check"></i> Pelanggan</div>
        </div>
      </div>
      <ul class="drawer-menu-list">
        <li class="drawer-menu-item">
          <button type="button" class="drawer-link" onclick="openProfileModal(); closeSideNav();" style="width: 100%; text-align: left; cursor: pointer;">
            <div class="drawer-link-left">
              <span class="drawer-link-num">08</span>
              <span><i class="bi bi-pencil-square" style="margin-right:6px;"></i> Edit Profil</span>
            </div>
          </button>
        </li>
        <li class="drawer-menu-item">
          <form method="POST" action="{{ route('customer.logout') }}" style="display: contents;">
            @csrf
            <button type="submit" class="drawer-link" style="width: 100%; text-align: left; cursor: pointer; background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2); color: #f87171;">
              <div class="drawer-link-left">
                <span class="drawer-link-num">09</span>
                <span><i class="bi bi-box-arrow-right" style="margin-right:6px;"></i> Keluar</span>
              </div>
            </button>
          </form>
        </li>
      </ul>
    </div>
  </div>

  <div class="drawer-footer">
    <div class="drawer-footer-info">
      Butuh bantuan? Hubungi kami untuk konsultasi gratis.
    </div>
    <a href="{{ \App\Helpers\FormatHelper::whatsappUrl('Halo Kafa Advertising, saya butuh bantuan') }}" target="_blank" class="drawer-wa-cta">
      <i class="bi bi-whatsapp"></i> Hubungi via WhatsApp
    </a>
  </div>
</aside>

<!-- Profile Edit Modal -->
<div class="profile-edit-modal" id="profileEditModal">
  <div class="profile-edit-card">
    <div class="profile-edit-header">
      <h3 class="profile-edit-title"><i class="bi bi-pencil-square" style="margin-right:6px; color:var(--primary);"></i> Edit Profil Pelanggan</h3>
      <button type="button" class="profile-edit-close" onclick="closeProfileModal()"><i class="bi bi-x-lg"></i></button>
    </div>

    <form method="POST" action="{{ route('customer.profile.update') }}">
      @csrf

      <div class="form-group">
        <label class="form-label" for="edit-username"><i class="bi bi-person"></i> Username</label>
        <input type="text" class="form-input" id="edit-username" name="username" value="{{ $user->username }}" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="edit-email"><i class="bi bi-envelope"></i> Email</label>
        <input type="email" class="form-input" id="edit-email" name="email" value="{{ $user->email }}" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="edit-phone"><i class="bi bi-telephone"></i> Nomor Telepon / WhatsApp</label>
        <input type="text" class="form-input" id="edit-phone" name="phone" value="{{ $user->phone ?? '' }}" placeholder="+62...">
      </div>

      <button type="submit" class="btn-save-profile"><i class="bi bi-check2-circle"></i> Simpan Perubahan</button>
    </form>
  </div>
</div>

<!-- Portal Content -->
<div class="portal-content">
  @if(session('success'))
    <div style="padding: 14px 18px; border-radius: 12px; background: #d1fae5; color: #065f46; font-size: 14px; font-weight: 600; margin-bottom: 24px; display:flex; align-items:center; gap:8px;">
      <i class="bi bi-check-circle-fill" style="font-size:18px;"></i>
      <span>{{ session('success') }}</span>
    </div>
  @endif

  <!-- Welcome Banner -->
  <div class="welcome-banner">
    <div class="welcome-badge"><i class="bi bi-stars"></i> Portal Pelanggan Kafa Advertising</div>
    <h1 class="welcome-title">Halo, {{ $user->username }}!</h1>
    <p class="welcome-subtitle">
      Selamat datang di pusat layanan pelanggan Kafa Advertising. Anda dapat melihat riwayat pengerjaan pesanan neon box Anda atau melakukan konsultasi proyek baru.
    </p>
    <a href="{{ \App\Helpers\FormatHelper::whatsappUrl('Halo Kafa Advertising, saya pelanggan (' . $user->username . ') ingin konsultasi pesanan neon box') }}" target="_blank" class="btn-cta-wa">
      <i class="bi bi-whatsapp"></i> Konsultasi & Pesan Custom via WhatsApp
    </a>
  </div>

  <!-- Orders Section -->
  <div class="section-card">
    <div class="section-header">
      <h2 class="section-title"><i class="bi bi-receipt" style="margin-right:6px; color:var(--primary);"></i> Riwayat & Status Pesanan Anda</h2>
    </div>

    @if($orders->count() > 0)
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>No. Order</th>
              <th>Tanggal</th>
              <th>Items Pesanan</th>
              <th>Total Biaya</th>
              <th>Status Pengerjaan</th>
              <th>Status Pembayaran</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($orders as $order)
              @php
                $dibayar = $order->total_dibayar ?? 0;
                $total = $order->total ?? 0;
                $sisa = max(0, $total - $dibayar);
                $isLunas = $dibayar >= $total && $total > 0;
                $statusLabels = [
                  'order' => 'Order Baru',
                  'on_progress' => 'Sedang Dikerjakan',
                  'selesai' => 'Selesai',
                  'cancelled' => 'Dibatalkan',
                ];
                $statusLabel = isset($statusLabels[$order->status]) ? $statusLabels[$order->status] : $order->status;
              @endphp
              <tr>
                <td><span class="order-id-badge">#ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}</span></td>
                <td><i class="bi bi-calendar3" style="font-size:11px; margin-right:4px;"></i>{{ $order->created_at->format('d M Y, H:i') }}</td>
                <td>
                  @if($order->items->count() > 0)
                    <i class="bi bi-box-seam" style="font-size:11px; margin-right:4px;"></i>{{ $order->items->pluck('product.nama')->filter()->join(', ') ?: 'Pesanan Custom' }}
                  @else
                    <i class="bi bi-box-seam" style="font-size:11px; margin-right:4px;"></i>Pesanan Signage
                  @endif
                </td>
                <td style="font-weight: 800; color: var(--primary);">
                  Rp {{ number_format($order->total, 0, ',', '.') }}
                </td>
                <td>
                  @php
                    $badgeClass = match($order->status) {
                      'selesai'    => 'badge-selesai',
                      'on_progress'=> 'badge-proses',
                      'dikemas'    => 'badge-proses',
                      'dikirim'    => 'badge-proses',
                      'cancelled'  => 'badge-cancelled',
                      default      => 'badge-pending',
                    };
                  @endphp
                  <span class="badge-status {{ $badgeClass }}" style="{{ $order->status === 'cancelled' ? 'background:#fee2e2; color:#991b1b;' : '' }}">
                    @if($order->status === 'selesai')
                      <i class="bi bi-check-circle" style="margin-right:3px;"></i>
                    @elseif($order->status === 'cancelled')
                      <i class="bi bi-x-circle" style="margin-right:3px;"></i>
                    @elseif(in_array($order->status, ['on_progress', 'dikemas', 'dikirim']))
                      <i class="bi bi-gear-wide-connected" style="margin-right:3px;"></i>
                    @else
                      <i class="bi bi-hourglass-split" style="margin-right:3px;"></i>
                    @endif
                    {{ $order->status_label }}
                  </span>
                </td>
                <td>
                  @if($order->status === \App\Models\Order::STATUS_CANCELLED)
                    <span class="badge-status" style="background:#f3f4f6; color:#6b7280;"><i class="bi bi-dash-circle" style="margin-right:3px;"></i> Dibatalkan</span>
                  @elseif($isLunas)
                    <span class="badge-status badge-selesai"><i class="bi bi-check-circle-fill" style="margin-right:3px;"></i> Lunas</span>
                  @elseif($dibayar > 0)
                    <span class="badge-status badge-proses"><i class="bi bi-clock-history" style="margin-right:3px;"></i> DP</span>
                    <div style="font-size:10px; color:var(--text-muted); margin-top:2px;">
                      Sisa: Rp {{ number_format($sisa, 0, ',', '.') }}
                    </div>
                  @else
                    <span class="badge-status badge-pending"><i class="bi bi-exclamation-circle" style="margin-right:3px;"></i> Belum Bayar</span>
                  @endif
                </td>
                <td>
                  <div style="display:flex; flex-direction:column; gap:6px;">
                    @if($order->status === \App\Models\Order::STATUS_CANCELLED)
                      {{-- Pesanan Dibatalkan: TIDAK ADA opsi bayar, hanya Detail Order --}}
                      <a href="{{ $order->isMidtrans() ? route('customer.order.midtrans', $order->id) : route('customer.order.detail', $order->id) }}" class="btn-order-wa" style="background:#f3f4f6; color:#4b5563; border:1px solid #d1d5db; padding:6px 12px; font-size:11px; display:inline-flex; align-items:center; justify-content:center; gap:4px; text-decoration:none;">
                        <i class="bi bi-eye"></i> Detail Order
                      </a>
                    @elseif(!$isLunas && $order->isEcommerce())
                      <a href="{{ route('customer.order.midtrans', $order->id) }}" class="btn-order-wa" style="background: linear-gradient(135deg, #4f46e5, #4338ca); padding:6px 12px; font-size:11px; display:inline-flex; align-items:center; justify-content:center; gap:4px; text-decoration:none;">
                        <i class="bi bi-wallet2"></i> Bayar Midtrans
                      </a>
                      <form action="{{ route('customer.order.cancel', $order->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan #ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}?');" style="margin:0;">
                        @csrf
                        <button type="submit" style="width:100%; padding:5px 8px; font-size:11px; font-weight:700; color:#dc2626; background:#fee2e2; border:1px solid #fca5a5; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; gap:4px; transition:all 0.2s;">
                          <i class="bi bi-x-circle"></i> Batalkan
                        </button>
                      </form>
                    @elseif(!$isLunas)
                      <a href="{{ route('customer.order.detail', $order->id) }}" class="btn-order-wa" style="padding:6px 12px; font-size:11px; display:inline-flex; align-items:center; justify-content:center; gap:4px; text-decoration:none;">
                        <i class="bi bi-receipt"></i> Bayar Manual (Bukti)
                      </a>
                      <form action="{{ route('customer.order.cancel', $order->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan #ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}?');" style="margin:0;">
                        @csrf
                        <button type="submit" style="width:100%; padding:5px 8px; font-size:11px; font-weight:700; color:#dc2626; background:#fee2e2; border:1px solid #fca5a5; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; gap:4px; transition:all 0.2s;">
                          <i class="bi bi-x-circle"></i> Batalkan
                        </button>
                      </form>
                    @else
                      <a href="{{ $order->isMidtrans() ? route('customer.order.midtrans', $order->id) : route('customer.order.detail', $order->id) }}" class="btn-order-wa" style="padding:6px 12px; font-size:11px; display:inline-flex; align-items:center; justify-content:center; gap:4px; text-decoration:none;">
                        <i class="bi bi-receipt"></i> Detail Order
                      </a>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div style="margin-top: 16px;">
        {{ $orders->links() }}
      </div>
    @else
      <div class="empty-state">
        <i class="bi bi-inbox" style="font-size:48px; color:var(--text-muted); display:block; margin-bottom:12px;"></i>
        <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 6px; color: var(--text-main);">Belum Ada Pesanan Terdaftar</h3>
        <p style="font-size: 13px; max-width: 400px; margin: 0 auto 16px;">
          Anda belum memiliki riwayat pesanan neon box. Silakan pilih produk di bawah atau hubungi tim kami untuk membuat pesanan custom.
        </p>
      </div>
    @endif
  </div>

  <!-- Catalog Section -->
  <div class="section-card">
    <div class="section-header" style="flex-wrap:wrap; gap:12px;">
      <div>
        <h2 class="section-title"><i class="bi bi-grid-fill" style="margin-right:6px; color:var(--primary);"></i> Katalog Pilihan Produk & Layanan</h2>
        <p style="font-size:13px; color:var(--text-muted); margin:4px 0 0;">Pilih kategori, tipe produk, atau urutan harga menggunakan filter dropdown di bawah.</p>
      </div>
      <a href="{{ route('katalog') }}" style="font-size: 13px; color: var(--primary); font-weight: 700; text-decoration: none; display:inline-flex; align-items:center; gap:4px;">
        Lihat Semua di Katalog <i class="bi bi-arrow-right"></i>
      </a>
    </div>

    <!-- Filter Select Dropdowns (Option Value) -->
    <div class="filter-select-row">
      <div class="filter-select-col">
        <select class="filter-select" id="customerCategorySelect" onchange="filterCustomerProducts()">
          <option value="semua" {{ (!request('kategori') || request('kategori') === 'semua') ? 'selected' : '' }}>-Semua Kategori-</option>
          @foreach($categories as $cat)
            <option value="{{ $cat->slug }}" {{ request('kategori') === $cat->slug ? 'selected' : '' }}>
              {{ $cat->nama }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="filter-select-col">
        <select class="filter-select" id="customerTipeSelect" onchange="filterCustomerProducts()">
          <option value="" {{ !request('tipe') ? 'selected' : '' }}>-Semua Tipe Produk-</option>
          <option value="ecommerce" {{ request('tipe') === 'ecommerce' ? 'selected' : '' }}>Beli Langsung (E-Commerce)</option>
          <option value="custom_wa" {{ request('tipe') === 'custom_wa' ? 'selected' : '' }}>Pesanan Kustom (WA)</option>
        </select>
      </div>

      <div class="filter-select-col">
        <select class="filter-select" id="customerSortSelect" onchange="filterCustomerProducts()">
          <option value="default" {{ (!request('sort') || request('sort') === 'default') ? 'selected' : '' }}>-Semua Urutan-</option>
          <option value="price-asc" {{ request('sort') === 'price-asc' ? 'selected' : '' }}>Harga: Terendah</option>
          <option value="price-desc" {{ request('sort') === 'price-desc' ? 'selected' : '' }}>Harga: Tertinggi</option>
          <option value="name-asc" {{ request('sort') === 'name-asc' ? 'selected' : '' }}>Nama: A - Z</option>
          <option value="name-desc" {{ request('sort') === 'name-desc' ? 'selected' : '' }}>Nama: Z - A</option>
        </select>
      </div>
    </div>

    <div class="products-mini-grid">
      @forelse($products as $prod)
        <div class="product-mini-card">
          <div style="position:relative; margin-bottom:12px;">
            @if($prod->foto_url)
              <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}" style="width:100%; height:150px; object-fit:cover; border-radius:10px; border:1px solid var(--border-color);">
            @else
              <div style="width:100%; height:150px; background:#1e293b; border-radius:10px; display:flex; align-items:center; justify-content:center; border:1px solid var(--border-color);">
                <i class="bi bi-image" style="font-size:36px; color:#64748b;"></i>
              </div>
            @endif
            <div style="position:absolute; top:8px; right:8px;">
              @if($prod->isEcommerce())
                <span style="display:inline-flex; align-items:center; gap:4px; font-size:10px; font-weight:800; padding:3px 8px; border-radius:12px; background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; box-shadow:0 2px 4px rgba(0,0,0,0.06);">
                  <i class="bi bi-cart3"></i> Ready Stock
                </span>
              @else
                <span style="display:inline-flex; align-items:center; gap:4px; font-size:10px; font-weight:800; padding:3px 8px; border-radius:12px; background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; box-shadow:0 2px 4px rgba(0,0,0,0.06);">
                  <i class="bi bi-whatsapp"></i> Custom WA
                </span>
              @endif
            </div>
          </div>
          <div class="product-mini-name">{{ $prod->nama }}</div>
          <div class="product-mini-price">{{ $prod->harga_display }}</div>
          <div class="product-mini-desc">{{ Str::limit($prod->deskripsi ?: 'Produk signage dan advertising berkualitas tinggi.', 80) }}</div>
          
          <div style="display:flex; flex-direction:column; gap:6px; margin-top:auto;">
            @if($prod->isEcommerce())
              <a href="{{ route('katalog.detail', [$prod->category->slug ?? 'produk', $prod->id]) }}" class="btn-order-wa" style="background: linear-gradient(135deg, #4f46e5, #4338ca);">
                <i class="bi bi-lightning-charge-fill"></i> Beli Sekarang
              </a>
            @else
              <a href="{{ \App\Helpers\FormatHelper::whatsappUrl('Halo Kafa Advertising, saya tertarik dengan produk *' . $prod->nama . '*') }}" target="_blank" class="btn-order-wa">
                <i class="bi bi-whatsapp"></i> Konsultasi WA
              </a>
            @endif
          </div>
        </div>
      @empty
        <div style="grid-column: 1 / -1; text-align:center; padding:40px 20px; color:var(--text-muted); background:var(--bg-main); border-radius:14px; border:1px dashed var(--border-color);">
          <i class="bi bi-search" style="font-size:32px; display:block; margin-bottom:8px; opacity:0.6;"></i>
          <strong>Tidak ada produk yang cocok dengan filter yang dipilih.</strong>
          <p style="font-size:13px; margin:4px 0 12px;">Coba pilih kategori atau filter lain untuk melihat produk yang tersedia.</p>
          <a href="{{ route('customer.dashboard') }}" class="btn-order-wa" style="display:inline-flex; width:auto; padding:6px 16px;">Reset Filter</a>
        </div>
      @endforelse
    </div>
  </div>
</div>

<script>
  function filterCustomerProducts() {
    const cat = document.getElementById('customerCategorySelect').value;
    const tipe = document.getElementById('customerTipeSelect').value;
    const sort = document.getElementById('customerSortSelect').value;

    const params = new URLSearchParams();
    if (cat && cat !== 'semua') params.set('kategori', cat);
    if (tipe) params.set('tipe', tipe);
    if (sort && sort !== 'default') params.set('sort', sort);

    window.location.href = '{{ route('customer.dashboard') }}' + (params.toString() ? '?' + params.toString() : '');
  }
  // Side Drawer Navigation Functions
  function toggleSideNav() {
    const backdrop = document.getElementById('sideDrawerBackdrop');
    const drawer = document.getElementById('sideDrawerNav');
    backdrop.classList.add('active');
    drawer.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeSideNav() {
    const backdrop = document.getElementById('sideDrawerBackdrop');
    const drawer = document.getElementById('sideDrawerNav');
    backdrop.classList.remove('active');
    drawer.classList.remove('active');
    document.body.style.overflow = '';
  }

  // Profile Modal Functions
  function openProfileModal() {
    const modal = document.getElementById('profileEditModal');
    modal.classList.add('active');
  }

  function closeProfileModal() {
    const modal = document.getElementById('profileEditModal');
    modal.classList.remove('active');
  }

  // Close modal when clicking outside
  document.addEventListener('click', function(event) {
    const modal = document.getElementById('profileEditModal');
    if (event.target === modal) {
      closeProfileModal();
    }
  });

  // Close modal on Escape key
  document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
      closeProfileModal();
      closeSideNav();
    }
  });

  function syncCustomerNavbarSpacer() {
    const nav = document.querySelector('nav.customer-navbar');
    const spacer = document.getElementById('customerNavbarSpacer');
    if (nav && spacer) {
      spacer.style.height = nav.offsetHeight + 'px';
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', syncCustomerNavbarSpacer);
  } else {
    syncCustomerNavbarSpacer();
  }
  window.addEventListener('resize', syncCustomerNavbarSpacer);
</script>
@endsection
