import type { Origin, Picture } from './types'

type Props = {
  picture: Picture | null
  origin: Origin
  size: 'small' | 'large'
}

/** The photo, or the pattern of the country while there is none. */
export function ProductPicture({ picture, origin, size }: Props) {
  if (picture === null) {
    return <div className={`aspect-square w-full rounded-lg ${origin === 'nepal' ? 'pattern-nepal' : 'pattern-japan'}`} />
  }

  return (
    <img
      src={size === 'small' ? picture.small_url : picture.url}
      alt={picture.alt}
      loading={size === 'small' ? 'lazy' : 'eager'}
      className="aspect-square w-full rounded-lg bg-stone-200 object-cover"
    />
  )
}
