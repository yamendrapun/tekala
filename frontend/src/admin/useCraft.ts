import { useOutletContext } from 'react-router'
import type { AdminCraft } from './types'

/** The craft of the page around, see CraftLayout */
export const useCraft = () => useOutletContext<AdminCraft>()
