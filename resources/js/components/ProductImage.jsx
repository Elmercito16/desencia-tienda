import Bottle from './Bottle'

export default function ProductImage({ product, className = '' }) {
  if (product.image) return <img src={product.image} alt={`${product.brand} ${product.name}`} className={className} loading="lazy" />
  return <Bottle color={product.color} kind={product.category?.type} label={product.brand} className={className} />
}
