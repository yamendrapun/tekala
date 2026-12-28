/** 4800 becomes ¥4,800. The API sends whole yen with tax. */
export function yen(amount: number): string {
  return `¥${amount.toLocaleString('en-US')}`
}
