import { money } from '../lib/utils'

export default function Price({ price, sale, from = false, size = '' }) {
  const onSale = sale != null && sale < price
  return (
    <span className={`price ${size}`}>
      {from && <small>Desde </small>}
      <strong className={onSale ? 'is-sale' : ''}>{money(onSale ? sale : price)}</strong>
      {onSale && <s>{money(price)}</s>}
    </span>
  )
}
