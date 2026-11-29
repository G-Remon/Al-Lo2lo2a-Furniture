import {products,categories} from '../../../lib/catalog';
export function GET(){return Response.json({demo:true,categories,products});}