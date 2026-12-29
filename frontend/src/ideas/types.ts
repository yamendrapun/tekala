import type { Origin, Picture } from '../products/types'

export type Idea = {
  id: number
  name: string
  description: string
  origin: Origin
  image: Picture | null
  status: 'open' | 'planned' | 'in_shop'
  votes_count: number
  /** Null for a visitor, who has to log in first */
  has_voted: boolean | null
  product_slug: string | null
}
