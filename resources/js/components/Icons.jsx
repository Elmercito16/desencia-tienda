const s = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinecap: 'round', strokeLinejoin: 'round' }
export const BagIcon = () => <svg viewBox="0 0 24 24" width="22" height="22" {...s}><path d="M5 8h14l-1.2 12H6.2z" /><path d="M9 8V6a3 3 0 0 1 6 0v2" /></svg>
export const SearchIcon = () => <svg viewBox="0 0 24 24" width="21" height="21" {...s}><circle cx="11" cy="11" r="6.5" /><path d="m20 20-4.2-4.2" /></svg>
export const MenuIcon = () => <svg viewBox="0 0 24 24" width="24" height="24" {...s}><path d="M4 7h16M4 12h16M4 17h10" /></svg>
export const CloseIcon = () => <svg viewBox="0 0 24 24" width="22" height="22" {...s}><path d="M6 6l12 12M18 6 6 18" /></svg>
export const ChevronIcon = () => <svg viewBox="0 0 24 24" width="14" height="14" {...s}><path d="m6 9 6 6 6-6" /></svg>
export const BellIcon = () => <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" {...s}><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z" /><path d="M10 20a2 2 0 0 0 4 0" /></svg>
export const PlusIcon = () => <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" {...s}><path d="M12 5v14M5 12h14" /></svg>
export const TrashIcon =() => <svg viewBox="0 0 24 24" width="17" height="17" {...s}><path d="M5 7h14M10 7V5h4v2M7 7l1 13h8l1-13" /></svg>
export const WhatsIcon = () => (
  <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.5l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .1-1.3c0-.1-.2-.2-.5-.3Z" /></svg>
)
/** Ícono del Libro de Reclamaciones (libro abierto) */
export const BookIcon = ({ size = 44 }) => (
  <svg viewBox="0 0 48 48" width={size} height={size} className="book-icon" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="2" strokeLinejoin="round" strokeLinecap="round">
    <path d="M24 12c-4-3-10-4-17-3v27c7-1 13 0 17 3 4-3 10-4 17-3V9c-7-1-13 0-17 3z" />
    <path d="M24 12v27" />
    <path d="M11 16c3.5-.3 6.5.2 9 1.4M11 22c3.5-.3 6.5.2 9 1.4M11 28c3.5-.3 6.5.2 9 1.4M28 17.4c2.5-1.2 5.5-1.7 9-1.4M28 23.4c2.5-1.2 5.5-1.7 9-1.4" />
  </svg>
)
