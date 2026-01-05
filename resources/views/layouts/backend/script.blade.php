 <!-- Vendor js -->
 <script src="{{ asset('assets/js/vendor.min.js') }}"></script>

 <!-- App js -->
 <script src="{{ asset('assets/js/app.js') }}"></script>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>

 <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


 <script>
     function toBaseUnit(input, conversionFactor, whereFactor, baseConversionFactor, fromUom, toUom) {
         if (!conversionFactor || !whereFactor || !baseConversionFactor) {
             return parseFloat(input) || 0;
         }

         let fromUomCount = 0,
             toUomCount = 0;

         if (typeof input === 'string' && input.includes(',')) {
             [fromUomCount, toUomCount] = input.split(',').map(num => parseFloat(num) || 0);
         } else if (typeof input === 'string') {
             const pattern = new RegExp(
                 `(?:(\\d+\\.?\\d*)\\s*${fromUom}\\s*)?(?:,\\s*)?(?:(\\d*\\.?\\d*)\\s*${toUom})?`, 'i');
             const matches = input.match(pattern);
             fromUomCount = matches && matches[1] ? parseFloat(matches[1]) : 0;
             toUomCount = matches && matches[2] ? parseFloat(matches[2]) : 0;
         } else {
             return parseFloat(input) || 0;
         }

         const intermediateQuantity = (fromUomCount * conversionFactor) + toUomCount;
         const baseQuantity = (intermediateQuantity * baseConversionFactor) / whereFactor;
         return baseQuantity;
     }

     function toAlternativeUnit(baseQuantity, conversionFactor, whereFactor, baseConversionFactor, fromUom,
         toUom) {
         if (!conversionFactor || !whereFactor || !baseConversionFactor) {
             return baseQuantity + ' ' + toUom;
         }

         const intermediateQuantity = (baseQuantity * whereFactor) / baseConversionFactor;
         const fromUomCount = Math.floor(intermediateQuantity / conversionFactor);
         const toUomCount = (intermediateQuantity % conversionFactor).toFixed(2);

         const result = [];
         if (fromUomCount > 0) {
             result.push(`${fromUomCount} ${fromUom}`);
         }
         if (toUomCount > 0 || result.length === 0) {
             result.push(`${toUomCount} ${toUom}`);
         }
         return result.join(' ');
     }
 </script>

 @stack('js')
