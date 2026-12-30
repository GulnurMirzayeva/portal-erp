<aside class="vertical-menu" id="vertical-menu">
    {{-- Brand Logo --}}
    <div class="navbar-brand-box">
        <a href="{{ auth()->user()->homeRoute() }}" class="logo logo-dark">
            <span class="logo-sm">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="brand-icon">
                    <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                    <polyline points="2 17 12 22 22 17"></polyline>
                    <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
            </span>
            <span class="logo-lg">
                <span class="brand-wrapper">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="brand-icon">
                        <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                        <polyline points="2 17 12 22 22 17"></polyline>
                        <polyline points="2 12 12 17 22 12"></polyline>
                    </svg>
                    <span class="brand-title">PORTAL <span class="brand-accent">ERP</span></span>
                </span>
            </span>
        </a>
    </div>

    {{-- Menu Scroll Container --}}
    <div class="sidebar-scroll" id="sidebarScroll">
        <ul class="metismenu list-unstyled" id="side-menu">

            {{-- =====================================================
                 1. ÜMUMİ (Dashboard, Filiallar)
                 ===================================================== --}}
            @canany(['dashboard.view', 'branches.view'])
            <li class="menu-title">ÜMUMİ</li>

            {{-- Dashboard --}}
            @can('dashboard.view')
            <li class="{{ request()->routeIs('dashboard') ? 'mm-active' : '' }}">
                <a href="{{ route('dashboard') }}" class="waves-effect {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="Dashboard">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <rect width="7" height="9" x="3" y="3" rx="1"></rect>
                        <rect width="7" height="5" x="14" y="3" rx="1"></rect>
                        <rect width="7" height="9" x="14" y="12" rx="1"></rect>
                        <rect width="7" height="5" x="3" y="16" rx="1"></rect>
                    </svg>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>
            @endcan

            {{-- Filiallar --}}
            @can('branches.view')
            <li class="{{ request()->routeIs('branches.*') ? 'mm-active' : '' }}">
                <a href="{{ route('branches.index') }}" class="waves-effect {{ request()->routeIs('branches.*') ? 'active' : '' }}" title="Filiallar">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <path d="M3 21h18"></path>
                        <path d="M5 21V7l8-4v18"></path>
                        <path d="M19 21V11l-6-4"></path>
                    </svg>
                    <span class="menu-text">Filiallar</span>
                </a>
            </li>
            @endcan
            @endcanany

            {{-- =====================================================
                 2. DEPARTAMENTLƏR (HRM, Marketing, Mühasibatlıq)
                 ===================================================== --}}
            @canany([
                'structure.view', 'staffing.view', 'employees.view', 'worker-types.view', 'worker-time-types.view', 'tabel.view', 'attendance.view', 'hr-documents.view',
                'crm.overview.view', 'crm.inquiries.view', 'crm.traffic.view', 'crm.yearly.view', 'crm.competitors.view',
                'accounting.view', 'expenses.view', 'expense-classifications.view'
            ])
            <li class="menu-title">DEPARTAMENTLƏR</li>
            @endcanany

            {{-- 1) HRM (İnsan Resursları, Ştat, Tabel, Davamiyyət QR, Sənədlər) --}}
            @canany(['structure.view', 'staffing.view', 'employees.view', 'worker-types.view', 'worker-time-types.view', 'tabel.view', 'attendance.view', 'hr-documents.view'])
            @php
                $isEmployeesSubActive = request()->routeIs('employees.*') || request()->routeIs('worker-types.*') || request()->routeIs('worker-time-types.*');
                $isAttendanceSubActive = request()->routeIs('attendance.*');
                $isDocumentsSubActive = request()->routeIs('hr-documents.*');
                $activeDocType = request()->query('type', 'explanation');
                $isHrmActive = request()->routeIs('structure.*')
                    || request()->routeIs('staffing.*')
                    || request()->routeIs('hr-staffing.*')
                    || $isEmployeesSubActive
                    || request()->routeIs('tabel.*')
                    || $isAttendanceSubActive
                    || $isDocumentsSubActive;
            @endphp
            <li class="{{ $isHrmActive ? 'mm-active' : '' }}">
                <a href="javascript:void(0);" class="waves-effect has-arrow {{ $isHrmActive ? 'active' : '' }}" data-toggle="sub-menu" data-target="#menuHrm" title="HRM">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <span class="menu-text">HRM</span>
                    <span class="menu-arrow">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </a>
                <ul class="sub-menu {{ $isHrmActive ? 'show' : '' }}" id="menuHrm">
                    @can('structure.view')
                    <li>
                        <a href="{{ route('structure.index') }}" class="{{ request()->routeIs('structure.*') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Struktur
                        </a>
                    </li>
                    @endcan

                    @can('staffing.view')
                    <li>
                        <a href="{{ route('staffing.index') }}" class="{{ request()->routeIs('staffing.*') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Ştat Cədvəli
                        </a>
                    </li>
                    @endcan

                    @can('employees.view')
                    <li>
                        <a href="{{ route('hr-staffing.index') }}" class="{{ request()->routeIs('hr-staffing.*') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Aylıq Ştat Cədvəli
                        </a>
                    </li>
                    @endcan

                    {{-- İşçilər alt bölməsi --}}
                    @canany(['employees.view', 'worker-types.view', 'worker-time-types.view'])
                    <li class="has-nested {{ $isEmployeesSubActive ? 'mm-active' : '' }}">
                        <a href="javascript:void(0);" class="waves-effect has-arrow {{ $isEmployeesSubActive ? 'active' : '' }}" data-toggle="sub-menu" data-target="#menuHrmEmployees">
                            <span class="sub-bullet"></span>
                            <span class="menu-text">İşçilər</span>
                            <span class="menu-arrow">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </span>
                        </a>
                        <ul class="sub-menu sub-menu-nested {{ $isEmployeesSubActive ? 'show' : '' }}" id="menuHrmEmployees">
                            @can('employees.view')
                            <li>
                                <a href="{{ route('employees.index') }}" class="{{ request()->routeIs('employees.*') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> İşçilər Siyahısı
                                </a>
                            </li>
                            @endcan
                            @can('worker-types.view')
                            <li>
                                <a href="{{ route('worker-types.index') }}" class="{{ request()->routeIs('worker-types.*') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> İşçi Tipləri & Bonuslar
                                </a>
                            </li>
                            @endcan
                            @can('worker-time-types.view')
                            <li>
                                <a href="{{ route('worker-time-types.index') }}" class="{{ request()->routeIs('worker-time-types.*') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> İş Vaxtı & Smen Tipləri
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcanany

                    @can('tabel.view')
                    <li>
                        <a href="{{ route('tabel.index') }}" class="{{ request()->routeIs('tabel.*') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Tabel
                        </a>
                    </li>
                    @endcan

                    {{-- Davamiyyət (QR) alt bölməsi --}}
                    @can('attendance.view')
                    <li class="has-nested {{ $isAttendanceSubActive ? 'mm-active' : '' }}">
                        <a href="javascript:void(0);" class="waves-effect has-arrow {{ $isAttendanceSubActive ? 'active' : '' }}" data-toggle="sub-menu" data-target="#menuHrmAttendance">
                            <span class="sub-bullet"></span>
                            <span class="menu-text">Davamiyyət (QR)</span>
                            <span class="menu-arrow">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </span>
                        </a>
                        <ul class="sub-menu sub-menu-nested {{ $isAttendanceSubActive ? 'show' : '' }}" id="menuHrmAttendance">
                            <li>
                                <a href="{{ route('attendance.index') }}" class="{{ request()->routeIs('attendance.index') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> Giriş-Çıxış Jurnalı
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.violations') }}" class="{{ request()->routeIs('attendance.violations') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> Şübhəli / Yanlış Cəhdlər
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.branches') }}" class="{{ request()->routeIs('attendance.branches') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> Filiallar & QR Kodlar
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.workers') }}" class="{{ request()->routeIs('attendance.workers') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> İşçilər & PIN Kodlar
                                </a>
                            </li>
                            @can('attendance.settings.view')
                            <li>
                                <a href="{{ route('attendance.settings') }}" class="{{ request()->routeIs('attendance.settings') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> Tənzimləmələr
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan

                    {{-- Sənədlər alt bölməsi --}}
                    @can('hr-documents.view')
                    <li class="has-nested {{ $isDocumentsSubActive ? 'mm-active' : '' }}">
                        <a href="javascript:void(0);" class="waves-effect has-arrow {{ $isDocumentsSubActive ? 'active' : '' }}" data-toggle="sub-menu" data-target="#menuHrmDocuments">
                            <span class="sub-bullet"></span>
                            <span class="menu-text">Sənədlər</span>
                            <span class="menu-arrow">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </span>
                        </a>
                        <ul class="sub-menu sub-menu-nested {{ $isDocumentsSubActive ? 'show' : '' }}" id="menuHrmDocuments">
                            <li>
                                <a href="{{ route('hr-documents.index', ['type' => 'explanation']) }}" class="{{ $isDocumentsSubActive && $activeDocType === 'explanation' ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> İzahatlar
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('hr-documents.index', ['type' => 'application']) }}" class="{{ $isDocumentsSubActive && $activeDocType === 'application' ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> Ərizələr
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('hr-documents.index', ['type' => 'leave']) }}" class="{{ $isDocumentsSubActive && $activeDocType === 'leave' ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> İcazələr
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('hr-documents.index', ['type' => 'vacation']) }}" class="{{ $isDocumentsSubActive && $activeDocType === 'vacation' ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> Məzuniyyətlər
                                </a>
                            </li>
                        </ul>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcanany

            {{-- 2) Marketing (köhnə CRM) --}}
            @canany(['crm.overview.view', 'crm.inquiries.view', 'crm.traffic.view', 'crm.yearly.view', 'crm.competitors.view'])
            @php
                $isMarketingActive = request()->routeIs('crm.*');
            @endphp
            <li class="{{ $isMarketingActive ? 'mm-active' : '' }}">
                <a href="javascript:void(0);" class="waves-effect has-arrow {{ $isMarketingActive ? 'active' : '' }}" data-toggle="sub-menu" data-target="#menuMarketing" title="Marketing">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <path d="M3 11l18-5v12L3 13v-2z"></path>
                        <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path>
                    </svg>
                    <span class="menu-text">Marketing</span>
                    <span class="menu-arrow">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </a>
                <ul class="sub-menu {{ $isMarketingActive ? 'show' : '' }}" id="menuMarketing">
                    @can('crm.inquiries.view')
                    <li>
                        <a href="{{ route('crm.inquiries.index') }}" class="{{ request()->routeIs('crm.inquiries.*') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Müraciət Statistikası
                        </a>
                    </li>
                    @endcan
                    @can('crm.overview.view')
                    <li>
                        <a href="{{ route('crm.index') }}" class="{{ request()->routeIs('crm.index') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Ümumi Statistika
                        </a>
                    </li>
                    @endcan
                    @can('crm.traffic.view')
                    <li>
                        <a href="{{ route('crm.traffic.index') }}" class="{{ request()->routeIs('crm.traffic.index') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Trafik və Sosial Media
                        </a>
                    </li>
                    @endcan
                    @can('crm.yearly.view')
                    <li>
                        <a href="{{ route('crm.traffic.yearly') }}" class="{{ request()->routeIs('crm.traffic.yearly') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> İllik Trafik Müqayisəsi
                        </a>
                    </li>
                    @endcan
                    @can('crm.competitors.view')
                    <li>
                        <a href="{{ route('crm.competitors.index') }}" class="{{ request()->routeIs('crm.competitors.*') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Rəqib Analizi
                        </a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcanany

            {{-- 3) Mühasibatlıq --}}
            @canany(['accounting.view', 'expenses.view', 'expense-classifications.view'])
            @php
                $isAccountingActive = request()->routeIs('accounting.*') || request()->routeIs('expenses.*') || request()->routeIs('expense-classifications.*');
                $isExpensesActive = request()->routeIs('expenses.*') || request()->routeIs('expense-classifications.*');
            @endphp
            <li class="{{ $isAccountingActive ? 'mm-active' : '' }}">
                <a href="javascript:void(0);" class="waves-effect has-arrow {{ $isAccountingActive ? 'active' : '' }}" data-toggle="sub-menu" data-target="#menuAccounting" title="Mühasibatlıq">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <rect width="16" height="20" x="4" y="2" rx="2"></rect>
                        <line x1="8" x2="16" y1="6" y2="6"></line>
                        <line x1="16" x2="16" y1="14"></line>
                        <path d="M16 10h.01"></path>
                        <path d="M12 10h.01"></path>
                        <path d="M8 10h.01"></path>
                        <path d="M12 14h.01"></path>
                        <path d="M8 14h.01"></path>
                        <path d="M12 18h.01"></path>
                        <path d="M8 18h.01"></path>
                    </svg>
                    <span class="menu-text">Mühasibatlıq</span>
                    <span class="menu-arrow">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </a>
                <ul class="sub-menu {{ $isAccountingActive ? 'show' : '' }}" id="menuAccounting">
                    @can('accounting.view')
                    <li>
                        <a href="{{ route('accounting.index') }}" class="{{ request()->routeIs('accounting.*') ? 'active' : '' }}">
                            <span class="sub-bullet"></span> Elektron Qaimələr
                        </a>
                    </li>
                    @endcan

                    @canany(['expenses.view', 'expense-classifications.view'])
                    <li class="has-nested {{ $isExpensesActive ? 'mm-active' : '' }}">
                        <a href="javascript:void(0);" class="waves-effect has-arrow {{ $isExpensesActive ? 'active' : '' }}" data-toggle="sub-menu" data-target="#menuExpenses">
                            <span class="sub-bullet"></span>
                            <span class="menu-text">Xərclər</span>
                            <span class="menu-arrow">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </span>
                        </a>
                        <ul class="sub-menu sub-menu-nested {{ $isExpensesActive ? 'show' : '' }}" id="menuExpenses">
                            @can('expenses.view')
                            <li>
                                <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> Xərclərin siyahısı
                                </a>
                            </li>
                            @endcan
                            @can('expense-classifications.view')
                            <li>
                                <a href="{{ route('expense-classifications.index') }}" class="{{ request()->routeIs('expense-classifications.*') ? 'active' : '' }}">
                                    <span class="sub-bullet"></span> Təsnifatlar
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcanany
                </ul>
            </li>
            @endcanany

        </ul>
    </div>
</aside>
