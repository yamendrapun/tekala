import type { Address } from './types'

/** In the order of a Japanese address, in both languages, because this is what is on the parcel. */
export function AddressText({ address }: { address: Omit<Address, 'id'> }) {
  return (
    <span className="block wrap-anywhere">
      <span className="block font-medium">{address.name}</span>
      <span className="block">〒{address.postal_code}</span>
      <span className="block">
        {address.prefecture} {address.city} {address.line1} {address.line2}
      </span>
      <span className="block">{address.phone}</span>
    </span>
  )
}
