import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 0c1.3 10.6 8.4 17.7 20 20-11.6 2.3-18.7 9.4-20 20-1.3-10.6-8.4-17.7-20-20C11.6 17.7 18.7 10.6 20 0Z" />
        </svg>
    );
}
