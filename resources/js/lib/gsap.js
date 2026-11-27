/**
 * GSAP: animaciones de la tienda (licencia estándar gratuita de GSAP, https://gsap.com/standard-license).
 * Los complementos se registran una sola vez aquí; importa desde este archivo y no desde 'gsap'.
 */
import { gsap } from 'gsap'
import { ScrollTrigger } from 'gsap/ScrollTrigger'
import { SplitText } from 'gsap/SplitText'
import { useGSAP } from '@gsap/react'

gsap.registerPlugin(ScrollTrigger, SplitText, useGSAP)

/** ¿El cliente acepta animaciones? (si activó "reducir movimiento" en su equipo, no) */
export const prefersMotion = () =>
  typeof window !== 'undefined' && !window.matchMedia('(prefers-reduced-motion: reduce)').matches

/** ¿Usa mouse? (los efectos que siguen al cursor no tienen sentido en pantallas táctiles) */
export const hasFinePointer = () =>
  typeof window !== 'undefined' && window.matchMedia('(hover: hover) and (pointer: fine)').matches

export { gsap, ScrollTrigger, SplitText, useGSAP }
