import type { Idea } from '../ideas/types'
import type { Review } from '../reviews/types'

export type Origin = 'nepal' | 'japan'

export type Picture = { url: string; small_url: string; alt: string }

export type Category = { slug: string; name: string; products_count: number }

export type Product = {
  id: number
  slug: string
  name: string
  origin: Origin
  price: number
  stock: number
  rating: number | null
  reviews_count: number
  category: Pick<Category, 'slug' | 'name'>
  image: Picture | null
}

export type ProductDetail = Product & {
  description: string
  images: Picture[]
  /** Null for a visitor, who has to log in first */
  can_review: boolean | null
  my_review: Review | null
  /** The vote to bring a sold-out craft back */
  product_idea: Idea | null
}

export type Page<T> = {
  data: T[]
  meta: { current_page: number; last_page: number; total: number }
}
