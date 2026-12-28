import { useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { ConfirmButton } from '../components/ConfirmButton'
import { LoadError } from '../components/LoadError'
import { api } from '../lib/api'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { AddressForm } from '../orders/AddressForm'
import { AddressText } from '../orders/AddressText'
import type { Address } from '../orders/types'
import { useText } from '../text/locale'

export function AddressesPage() {
  const text = useText()
  const addresses = useApi<{ data: Address[] }>('/addresses')
  usePageTitle(text.addresses)

  return (
    <>
      <h1 className="mb-6 text-3xl font-bold">{text.addresses}</h1>

      {addresses.isPending ? (
        <p role="status">{text.loading}</p>
      ) : addresses.isError ? (
        <LoadError error={addresses.error} onRetry={addresses.refetch} />
      ) : (
        <AddressList addresses={addresses.data.data} />
      )}
    </>
  )
}

function AddressList({ addresses }: { addresses: Address[] }) {
  const text = useText()
  const queryClient = useQueryClient()
  // One form at a time, so that nobody forgets to save the other one
  const [open, setOpen] = useState<number | 'new' | null>(null)

  async function remove(address: Address) {
    await api(`/addresses/${address.id}`, { method: 'DELETE' })
    await queryClient.invalidateQueries({ queryKey: ['/addresses'] })
  }

  return (
    <div className="max-w-2xl space-y-4">
      {addresses.length === 0 && <p>{text.noAddresses}</p>}

      <ul className="space-y-4">
        {addresses.map((address) => (
          <li key={address.id} className="rounded-lg border border-stone-200 bg-white p-5">
            {open === address.id ? (
              <AddressForm address={address} onSaved={() => setOpen(null)} onCancel={() => setOpen(null)} />
            ) : (
              <>
                <AddressText address={address} />
                <div className="mt-2 flex flex-wrap gap-x-6">
                  <button
                    type="button"
                    aria-label={`${text.change}: ${address.name}, ${address.line1}`}
                    onClick={() => setOpen(address.id)}
                    className="py-2.5 text-stone-700 underline"
                  >
                    {text.change}
                  </button>
                  <ConfirmButton
                    label={text.remove}
                    fullLabel={`${text.remove}: ${address.name}, ${address.line1}`}
                    question={text.reallyDeleteAddress}
                    yes={text.yesDelete}
                    onConfirm={() => remove(address)}
                  />
                </div>
              </>
            )}
          </li>
        ))}
      </ul>

      {open === 'new' ? (
        <section className="rounded-lg border border-stone-200 bg-white p-5">
          <h2 className="mb-4 text-xl font-bold">{text.newAddress}</h2>
          <AddressForm onSaved={() => setOpen(null)} onCancel={() => setOpen(null)} />
        </section>
      ) : (
        <button type="button" onClick={() => setOpen('new')} className="button-main">
          {text.addAddress}
        </button>
      )}
    </div>
  )
}
