import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="32" height="32" rx="8" fill="#0D9F80" />
            <path d="M10 9H22V12.5H13.8V14.8H20.5V18.2H13.8V23H10V9Z" fill="white" />
        </svg>
    );
}
