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
}

export type Page<T> = {
  data: T[]
  meta: { current_page: number; last_page: number; total: number }
}
