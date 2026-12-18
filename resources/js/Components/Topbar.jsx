import { useState, useRef, useEffect } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Menu, User, LogOut, ChevronDown, Building2, BookOpen } from 'lucide-react';
import NotificationDropdown from '@/Components/Notifications/NotificationDropdown';

export default function Topbar({ onMenuClick }) {
    const { url, props } = usePage();
    const { auth } = props;
    const user = auth.user;
    const isGuideActive = url.startsWith('/panduan');
    const [dropdownOpen, setDropdownOpen] = useState(false);
    const dropdownRef = useRef(null);

    useEffect(() => {
        function handleClickOutside(event) {
            if (dropdownRef.current && !dropdownRef.current.contains(event.target)) {
                setDropdownOpen(false);
            }
        }
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const roleLabels = {
        super_admin: 'Super Admin',
        manager_spi: 'Manager',
        auditor: 'Staf Sekretariat',
        auditee: 'PIC Departemen',
    };

    const displayName = user?.name || 'Super Admin';

    const formatRoleFallback = (code) =>
        code
            ? String(code)
                  .replace(/_/g, ' ')
                  .replace(/\b\w/g, (c) => c.toUpperCase())
            : '';

    const displayRoleLabel = auth.role_label || roleLabels[user?.role] || formatRoleFallback(user?.role);
    const displayRoleBadgeStyle = 'bg-gray-100 text-gray-700 border-gray-200';

    return (
        <header className="sticky top-0 z-30 flex h-16 w-full items-center justify-between border-b border-gray-200 bg-white px-4 sm:px-6 lg:px-8 shadow-sm print:hidden">
            <div className="flex items-center space-x-3">
                <button
                    type="button"
                    onClick={onMenuClick}
                    className="rounded-lg p-2 text-gray-500 hover:bg-gray-100 focus:outline-none lg:hidden"
                >
                    <Menu className="h-6 w-6" />
                </button>

                <div className="hidden sm:flex items-center text-xs font-medium text-gray-600 bg-slate-100 px-3 py-1.5 rounded-full border border-gray-200">
                    <Building2 className="w-3.5 h-3.5 me-1.5 text-gray-500" />
                    <span>SIAK — Sistem Informasi Administrasi Komisaris</span>
                </div>
            </div>

            <div className="flex items-center space-x-2">
                {/* E-Book Panduan Sistem Shortcut */}
                <div className="relative group">
                    <Link
                        href={route('guide.index')}
                        aria-label="Panduan Sistem"
                        className={`flex items-center justify-center p-2 rounded-full transition focus:outline-none ${
                            isGuideActive
                                ? 'bg-gray-100 text-gray-900'
                                : 'text-gray-500 hover:text-gray-800 hover:bg-gray-100'
                        }`}
                    >
                        <BookOpen className="w-5 h-5" />
                    </Link>
                    <span className="pointer-events-none absolute left-1/2 -translate-x-1/2 top-full mt-1.5 whitespace-nowrap rounded-md bg-gray-900 px-2.5 py-1 text-[11px] font-medium text-white opacity-0 shadow-md transition-opacity duration-150 group-hover:opacity-100 z-50">
                        Panduan Sistem
                    </span>
                </div>

                {/* Notification Dropdown Component */}
                <NotificationDropdown />

                {/* User Dropdown */}
                <div className="relative" ref={dropdownRef}>
                    <button
                        type="button"
                        onClick={() => setDropdownOpen(!dropdownOpen)}
                        className="flex items-center space-x-3 rounded-full p-1.5 transition-colors hover:bg-gray-50 focus:outline-none"
                    >
                        <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[#194f2b] text-white text-sm font-semibold shadow-inner">
                            {displayName ? displayName.charAt(0).toUpperCase() : 'U'}
                        </div>
                        <div className="hidden text-left md:block">
                            <div className="text-sm font-medium text-gray-800 leading-tight">
                                {displayName}
                            </div>
                            <span className={`inline-block mt-0.5 text-[10px] font-semibold px-2 py-0.5 rounded-full border ${displayRoleBadgeStyle}`}>
                                {displayRoleLabel}
                            </span>
                        </div>
                        <ChevronDown className="h-4 w-4 text-gray-400 hidden md:block" />
                    </button>

                    {dropdownOpen && (
                        <div className="absolute right-0 mt-2 w-56 rounded-lg bg-white py-1.5 shadow-xl ring-1 ring-black ring-opacity-5 z-50">
                            <div className="border-b border-gray-100 px-4 py-2.5 md:hidden">
                                <div className="text-sm font-medium text-gray-800">{displayName}</div>
                                <div className="text-xs text-gray-500">{user?.email}</div>
                                <span className={`inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded-full border ${displayRoleBadgeStyle}`}>
                                    {displayRoleLabel}
                                </span>
                            </div>

                            <Link
                                href={route('profile.edit')}
                                onClick={() => setDropdownOpen(false)}
                                className="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-800"
                            >
                                <User className="me-2.5 h-4 w-4 text-gray-400" />
                                Pengaturan Profil
                            </Link>

                            <Link
                                href={route('logout')}
                                method="post"
                                as="button"
                                className="flex w-full items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50"
                            >
                                <LogOut className="me-2.5 h-4 w-4 text-red-500" />
                                Keluar
                            </Link>
                        </div>
                    )}
                </div>
            </div>
        </header>
    );
}
