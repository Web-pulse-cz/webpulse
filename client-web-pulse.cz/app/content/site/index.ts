import cs from './cs';
import de from './de';
import en from './en';
import pl from './pl';
import sk from './sk';
import type { SiteCopy } from './types';

export type { SiteCopy };

export const SITE_COPY: Record<string, SiteCopy> = { cs, sk, en, de, pl };
