import { useId } from 'react'

/** Frasco ilustrado que se usa cuando el producto todavía no tiene foto */
export default function Bottle({ color = '#2b2118', kind = 'perfume', label = '', className = '' }) {
  const id = useId().replace(/:/g, '')
  const initials = label.slice(0, 14).toUpperCase()

  if (kind === 'decant') {
    return (
      <svg viewBox="0 0 120 160" className={className} aria-hidden="true">
        <defs>
          <linearGradient id={`g${id}`} x1="0" x2="1">
            <stop offset="0" stopColor="#fff" stopOpacity=".55" />
            <stop offset=".35" stopColor="#fff" stopOpacity=".08" />
            <stop offset="1" stopColor="#000" stopOpacity=".18" />
          </linearGradient>
          <linearGradient id={`m${id}`} x1="0" x2="1">
            <stop offset="0" stopColor="#8d8a86" /><stop offset=".45" stopColor="#f1eee8" /><stop offset="1" stopColor="#6d6a66" />
          </linearGradient>
        </defs>
        <ellipse cx="60" cy="153" rx="26" ry="4" fill="#000" opacity=".12" />
        <rect x="51" y="6" width="18" height="22" rx="4" fill={`url(#m${id})`} />
        <rect x="48" y="27" width="24" height="7" rx="2" fill={`url(#m${id})`} />
        <rect x="44" y="34" width="32" height="118" rx="11" fill="#f7f3ec" opacity=".55" stroke="#00000018" />
        <rect x="46" y="62" width="28" height="88" rx="9" fill={color} />
        <rect x="44" y="34" width="32" height="118" rx="11" fill={`url(#g${id})`} />
        <rect x="47" y="88" width="26" height="30" rx="2" fill="#f4efe7" opacity=".92" />
        <text x="60" y="101" textAnchor="middle" fontSize="5.4" fontFamily="Jost, sans-serif" letterSpacing=".6" fill="#17130f">{initials.slice(0, 9)}</text>
        <text x="60" y="111" textAnchor="middle" fontSize="7" fontStyle="italic" fontFamily="Cormorant Garamond, serif" fill="#8a6a3a">D'esencia</text>
      </svg>
    )
  }

  return (
    <svg viewBox="0 0 120 160" className={className} aria-hidden="true">
      <defs>
        <linearGradient id={`g${id}`} x1="0" x2="1">
          <stop offset="0" stopColor="#fff" stopOpacity=".45" />
          <stop offset=".3" stopColor="#fff" stopOpacity=".06" />
          <stop offset=".8" stopColor="#000" stopOpacity=".1" />
          <stop offset="1" stopColor="#000" stopOpacity=".3" />
        </linearGradient>
        <linearGradient id={`c${id}`} x1="0" x2="1">
          <stop offset="0" stopColor="#6b4d22" /><stop offset=".45" stopColor="#e6c98f" /><stop offset="1" stopColor="#5b3f18" />
        </linearGradient>
      </defs>
      <ellipse cx="60" cy="153" rx="44" ry="5" fill="#000" opacity=".12" />
      <rect x="42" y="6" width="36" height="28" rx="4" fill={`url(#c${id})`} />
      <rect x="50" y="33" width="20" height="9" fill="#cdb48a" />
      <rect x="16" y="41" width="88" height="111" rx="16" fill={color} />
      <rect x="16" y="41" width="88" height="111" rx="16" fill={`url(#g${id})`} />
      <rect x="22" y="47" width="10" height="96" rx="5" fill="#fff" opacity=".16" />
      <rect x="32" y="82" width="56" height="36" rx="2" fill="#f4efe7" opacity=".94" />
      <text x="60" y="97" textAnchor="middle" fontSize="6" fontFamily="Jost, sans-serif" letterSpacing="1" fill="#17130f">{initials}</text>
      <text x="60" y="109" textAnchor="middle" fontSize="8" fontStyle="italic" fontFamily="Cormorant Garamond, serif" fill="#8a6a3a">D'esencia</text>
    </svg>
  )
}
